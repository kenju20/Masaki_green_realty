<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AgentApplication;
use App\Models\AgentDisplaySetting;
use App\Models\AgentProfile;
use App\Models\User;
use App\Notifications\AgentApplicationUpdate;
use App\Support\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/** Admin review of agent applications (B4). Super admins and Admins (ability manage-agents). */
class AgentApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), AgentApplication::STATUSES, true) ? $request->query('status') : 'open';
        $query = AgentApplication::query()->latest();
        $status === 'open' ? $query->whereIn('status', AgentApplication::OPEN) : $query->where('status', $status);

        $counts = AgentApplication::query()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.agents.applications', [
            'applications' => $query->paginate(25)->withQueryString(),
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    public function show(AgentApplication $application): View
    {
        return view('admin.agents.application', ['application' => $application->load('reviewer', 'user')]);
    }

    public function review(Request $request, AgentApplication $application): RedirectResponse
    {
        $this->allow($application, 'review');
        $this->mark($request, $application, 'under_review');
        $this->notify($application, 'under_review');

        return back()->with('status', 'Marked as under review. The applicant has been emailed.');
    }

    public function requestInfo(Request $request, AgentApplication $application): RedirectResponse
    {
        $this->allow($application, 'request_info');
        $data = $request->validate(['note' => ['required', 'string', 'max:2000']]);
        $this->mark($request, $application, 'more_info_needed', $data['note']);
        $this->notify($application, 'more_info_needed', $application->updateLink());

        return back()->with('status', 'The applicant has been emailed a private link to update their application.');
    }

    public function reject(Request $request, AgentApplication $application): RedirectResponse
    {
        $this->allow($application, 'reject');
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $this->mark($request, $application, 'rejected', $data['reason']);
        $this->notify($application, 'rejected');

        return back()->with('status', 'Application rejected. The applicant has been emailed the reason.');
    }

    /** Approval creates the agent account, profile and display settings, then emails a set-password link. */
    public function approve(Request $request, AgentApplication $application): RedirectResponse
    {
        $this->allow($application, 'approve');
        if (User::where('email', $application->email)->exists()) {
            return back()->withErrors(['approve' => 'An account with this email already exists, so it cannot be created again. Reject the application or contact the applicant.']);
        }

        $user = DB::transaction(function () use ($request, $application) {
            $user = new User(['name' => $application->name, 'email' => $application->email, 'phone' => $application->phone]);
            $user->role = 'agent';
            $user->status = 'active';
            $user->save(); // no password yet: set through the emailed link

            $profile = new AgentProfile([
                'display_name' => $application->name,
                'phone' => $application->phone,
                'photo_path' => $application->photo_path,
                'bio' => $application->bio,
                'areas' => $application->areas,
                'specialty' => $application->specialty,
            ]);
            $profile->slug = AgentProfile::uniqueSlug($application->name);
            $user->agentProfile()->save($profile);
            $user->agentDisplay()->save(new AgentDisplaySetting); // defaults: name, photo, bio shown (DEC-086)

            $application->user_id = $user->id;
            $this->mark($request, $application, 'approved', $application->admin_note);
            ActivityLog::record($request->user(), 'agent.created', $user, ['application_id' => $application->id]);

            return $user;
        });

        $token = Password::broker()->createToken($user);
        $this->notify($application, 'approved', route('password.reset', ['token' => $token, 'email' => $user->email]));

        return back()->with('status', 'Approved. The agent account was created and a set-password email sent.');
    }

    private function allow(AgentApplication $application, string $action): void
    {
        abort_unless($application->can($action), 409, 'This action is not available for an application that is '.strtolower($application->label()).'.');
    }

    private function mark(Request $request, AgentApplication $application, string $status, ?string $note = null): void
    {
        $from = $application->status;
        $application->status = $status;
        $application->admin_note = $note;
        $application->reviewed_by = $request->user()->id;
        $application->reviewed_at = now();
        $application->save();
        ActivityLog::record($request->user(), 'agent_application.'.$status, $application, ['from' => $from]);
    }

    private function notify(AgentApplication $application, string $event, ?string $link = null): void
    {
        Notification::route('mail', $application->email)->notify(new AgentApplicationUpdate($application, $event, $link));
    }
}
