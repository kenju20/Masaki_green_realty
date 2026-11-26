<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\AgentDetails;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** My profile for every staff member: password; agents also edit their public details (B15, DEC-117). */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $user = $request->user()->load('agentProfile', 'agentDisplay');

        return view('staff.profile', ['area' => $request->route('area'), 'user' => $user]);
    }

    public function password(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults(), 'different:current_password'],
        ], ['current_password.current_password' => 'Your current password is not correct.']);

        $user = $request->user();
        // other devices are signed out by AuthenticateSession (bootstrap/app.php); this one stays signed in
        $user->forceFill(['password' => $request->input('password'), 'remember_token' => Str::random(60)])->save();
        ActivityLog::record($user, 'password.changed');

        return back()->with('status', 'Password changed. Other devices have been signed out.');
    }

    public function details(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isAgent(), 403);
        AgentDetails::update($request, $user, $user);

        return back()->with('status', 'Profile saved. The changes are on the website now.');
    }
}
