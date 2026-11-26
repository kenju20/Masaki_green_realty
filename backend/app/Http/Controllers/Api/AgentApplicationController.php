<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AgentApplication;
use App\Models\User;
use App\Notifications\AgentApplicationUpdate;
use App\Support\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * "Become an agent" (B4, DEC-014, DEC-041): JSON for the React page (F21).
 * Basic details only; no ID or licence documents.
 */
class AgentApplicationController extends Controller
{
    /** Photo: JPG, PNG or WebP up to 5 MB, stored as uploaded until photo processing (B6). */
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
            $application->photo_path = $request->file('photo')->store('agents/applications', 'uploads');
        }
        $application->save();

        ActivityLog::record(null, 'agent_application.submitted', $application);
        Notification::route('mail', $email)->notify(new AgentApplicationUpdate($application, 'submitted'));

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
            $application->photo_path = $request->file('photo')->store('agents/applications', 'uploads');
            if ($old) {
                Storage::disk('uploads')->delete($old);
            }
        }
        $application->status = 'submitted';
        $application->save(); // changes updated_at, so the link stops working (one use)

        ActivityLog::record(null, 'agent_application.updated', $application);
        Notification::route('mail', $application->email)->notify(new AgentApplicationUpdate($application, 'submitted'));

        return response()->json(['message' => 'Thank you. Your updated application is back with our team.']);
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
