<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\StaffInvite;
use App\Support\ActivityLog;
use App\Support\Mailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Staff accounts (Super admins and Admins): Super admin only (B15, DEC-028, DEC-117).
 * Agents are managed on the Agents page; client accounts aren't listed.
 * Nobody types or sees a password: new staff set theirs from an emailed link.
 */
class UserController extends Controller
{
    public const ROLES = ['super_admin' => 'Super admin', 'admin' => 'Admin'];

    public function index(): View
    {
        return view('admin.users.index', [
            'users' => User::whereIn('role', array_keys(self::ROLES))->orderByRaw("role = 'super_admin' desc")->orderBy('name')->get(),
            'roles' => self::ROLES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(array_keys(self::ROLES))],
        ], ['email.unique' => 'An account with this email already exists.']);

        $user = new User(['name' => $data['name'], 'email' => Str::lower($data['email'])]);
        $user->role = $data['role'];
        $user->status = 'active';
        $user->save(); // no password: set from the emailed link
        ActivityLog::record($request->user(), 'user.invited', $user, ['role' => $user->role]);

        return back()->with('status', $this->invite($user)
            ? "{$user->name} was added. An email with a set-password link is on its way."
            : "{$user->name} was added, but the email could not be sent. Check Super admin > Email, then use \"Send invitation again\".");
    }

    public function resend(Request $request, User $user): RedirectResponse
    {
        $this->staffOnly($user);
        if ($user->password !== null) {
            return back()->withErrors(['user' => "{$user->name} has already set a password. They can use \"Forgot your password?\" on the sign-in page."]);
        }
        ActivityLog::record($request->user(), 'user.invite_resent', $user);

        return back()->with('status', $this->invite($user) ? "Invitation sent again to {$user->email}." : 'The email could not be sent. Check Super admin > Email.');
    }

    public function role(Request $request, User $user): RedirectResponse
    {
        $this->staffOnly($user);
        $data = $request->validate(['role' => ['required', Rule::in(array_keys(self::ROLES))]]);
        if ($error = $this->guard($request, $user, $data['role'] !== 'super_admin')) {
            return back()->withErrors(['user' => $error]);
        }
        if ($user->role !== $data['role']) {
            $from = $user->role;
            $user->role = $data['role'];
            $user->save();
            ActivityLog::record($request->user(), 'user.role_changed', $user, ['from' => $from, 'to' => $user->role]);
        }

        return back()->with('status', "{$user->name} is now ".self::ROLES[$user->role].'.');
    }

    public function suspend(Request $request, User $user): RedirectResponse
    {
        $this->staffOnly($user);
        if ($error = $this->guard($request, $user, true)) {
            return back()->withErrors(['user' => $error]);
        }
        // signed out on their next click (EnsureRole); "remember me" cookies stop working
        $user->forceFill(['status' => 'suspended', 'remember_token' => Str::random(60)])->save();
        ActivityLog::record($request->user(), 'user.suspended', $user);

        return back()->with('status', "{$user->name} is suspended and has been signed out.");
    }

    public function reactivate(Request $request, User $user): RedirectResponse
    {
        $this->staffOnly($user);
        $user->status = 'active';
        $user->save();
        ActivityLog::record($request->user(), 'user.reactivated', $user);

        return back()->with('status', "{$user->name} can sign in again.");
    }

    private function staffOnly(User $user): void
    {
        abort_unless($user->isAdmin(), 404);
    }

    /** Never on yourself, and never leave the site without an active Super admin. */
    private function guard(Request $request, User $user, bool $removesSuperAdmin): ?string
    {
        if ($user->is($request->user())) {
            return 'You can\'t change your own role or suspend yourself.';
        }
        $otherSupers = User::where('role', 'super_admin')->where('status', 'active')->whereKeyNot($user->id)->count();
        if ($removesSuperAdmin && $user->isSuperAdmin() && $user->isActive() && $otherSupers === 0) {
            return 'There must always be at least one active Super admin.';
        }

        return null;
    }

    private function invite(User $user): bool
    {
        $token = Password::broker()->createToken($user);

        return Mailer::send($user, new StaffInvite($user->role, route('password.reset', ['token' => $token, 'email' => $user->email])));
    }
}
