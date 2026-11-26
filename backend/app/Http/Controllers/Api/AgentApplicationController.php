<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentApplication;
use App\Models\User;
use App\Notifications\AgentApplicationUpdate;
use App\Notifications\StaffAlert;
use App\Support\ActivityLog;
use App\Support\ImageProcessor;
use App\Support\Mailer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * "Become an agent" (B4, DEC-014, DEC-041): JSON for the React page (F21).
 * Basic details only; no ID or licence documents.
 */
class AgentApplicationController extends Controller
{
    /** Photo: JPG, PNG or WebP up to 5 MB, saved as WebP 400 + 800 px (B6, K-009). */
    private const PHOTO_RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{7,30}$/'],
            'photo' => self::PHOTO_RULES,
            'bio' => ['nullable', 'string', 'max:2000'],
            'areas' => ['nullable', 'string', 'max:500'],
            'specialty' => ['nullable', 'string', 'max:160'],
        ];
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules() + [
            'email' => ['required', 'email', 'max:255'],
            'accept_terms' => ['accepted'],
        ]);
        $email = strtolower(trim($data['email']));

        if (User::where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'An account with this email already exists. Please contact us if you need help.']);
        }
        if (AgentApplication::where('email', $email)->whereIn('status', AgentApplication::OPEN)->exists()) {
            throw ValidationException::withMessages(['email' => 'An application with this email is already being reviewed.']);
        }

        $application = new AgentApplication([
            ...collect($data)->only(['name', 'phone', 'bio', 'areas', 'specialty'])->all(),
            'email' => $email,
            'agreed_terms_at' => now(),
        ]);
        $application->status = 'submitted';
        if ($request->hasFile('photo')) {
            $application->photo_path = $this->savePhoto($request);
        }
        $application->save();

        ActivityLog::record(null, 'agent_application.submitted', $application);
        Mailer::send($email, new AgentApplicationUpdate($application, 'submitted'));
        Mailer::send(config('company.admin_email'), new StaffAlert($application, 'application_received'));

        return response()->json(['message' => 'Thank you. Your application has been received and we have sent you a confirmation email.'], 201);
    }

    /** The applicant's current details, through the private "More info needed" link. */
    public function show(Request $request, AgentApplication $application): JsonResponse
    {
        $this->authorizeLink($request, $application);

        return response()->json([
            'application' => [
                ...$application->only(['name', 'email', 'phone', 'bio', 'areas', 'specialty']),
                'photo_url' => $application->photoUrl(),
                'admin_note' => $application->admin_note,
            ],
        ]);
    }

    /** The applicant updates their application; it goes back into the review queue. */
    public function update(Request $request, AgentApplication $application): JsonResponse
    {
        $this->authorizeLink($request, $application);
        $data = $request->validate($this->rules());

        $application->fill(collect($data)->only(['name', 'phone', 'bio', 'areas', 'specialty'])->all());
        if ($request->hasFile('photo')) {
            $old = $application->photo_path;
            $application->photo_path = $this->savePhoto($request);
            ImageProcessor::delete($old, ImageProcessor::AGENT_SIZES);
        }
        $application->status = 'submitted';
        $application->save(); // changes updated_at, so the link stops working (one use)

        ActivityLog::record(null, 'agent_application.updated', $application);
        Mailer::send($application->email, new AgentApplicationUpdate($application, 'submitted'));
        Mailer::send(config('company.admin_email'), new StaffAlert($application, 'application_updated'));

        return response()->json(['message' => 'Thank you. Your updated application is back with our team.']);
    }

    private function savePhoto(Request $request): string
    {
        return ImageProcessor::store($request->file('photo')->getRealPath(), 'agents/applications', ImageProcessor::AGENT_SIZES)['path'];
    }

    private function authorizeLink(Request $request, AgentApplication $application): void
    {
        abort_unless(
            $application->status === 'more_info_needed'
                && $application->validUpdateSignature($request->query('expires'), $request->query('signature')),
            403,
            'This link is no longer valid. Please contact us if you need help.',
        );
    }
}
