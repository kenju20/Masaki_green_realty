<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ActivityLog;
use App\Support\DiskUsage;
use App\Support\Maintenance;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Sign-in pages for staff (DEC-065, DEC-083): Super admins and Admins at /admin/login,
 * agents at /agent/login. A person can only sign in on their own area's page.
 */
class StaffAuthController extends Controller
{
    public const AREAS = [
        'admin' => ['super_admin', 'admin'],
        'agent' => ['agent'],
    ];

    public const MAX_ATTEMPTS = 5;      // per email + IP
    public const DECAY_SECONDS = 60;

    public function showLogin(string $area): View
    {
        return view('auth.login', ['area' => $area]);
    }

    public function login(Request $request, string $area): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'staff-login|'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => __('Too many sign-in attempts. Please try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $allowed = self::AREAS[$area];
        $ok = Auth::attemptWhen(
            $credentials,
            fn (User $user) => $user->isActive() && in_array($user->role, $allowed, true),
            $request->boolean('remember'),
        );

        if (! $ok) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
            // Same message for wrong password, wrong area and suspended accounts
            throw ValidationException::withMessages(['email' => __('These details do not match an account for this area.')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $user = $request->user();
        $user->forceFill(['last_login_at' => now()])->save();
        ActivityLog::record($user, 'staff.login', null, ['area' => $area]);

        return redirect()->intended(route($area.'.dashboard'));
    }

    public function logout(Request $request, string $area): RedirectResponse
    {
        ActivityLog::record($request->user(), 'staff.logout', null, ['area' => $area]);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route($area.'.login');
    }

    public function showForgot(string $area): View
    {
        return view('auth.forgot-password', ['area' => $area]);
    }

    public function sendResetLink(Request $request, string $area): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $user = User::where('email', $request->string('email'))->first();
        if ($user && in_array($user->role, self::AREAS[$area], true) && $user->isActive()) {
            Password::sendResetLink(['email' => $user->email]);
        }

        // Same answer whether or not the email exists, so nobody can find out who has an account
        return back()->with('status', __('If that email belongs to an account here, we have sent a link to reset the password.'));
    }

    public function showReset(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $area = 'admin';
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) use (&$area) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                $area = $user->isAgent() ? 'agent' : 'admin';
                ActivityLog::record($user, 'password.reset');
                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return redirect()->route($area.'.login')->with('status', __('Your password has been reset. Please sign in.'));
    }

    public function dashboard(string $area): View
    {
        Maintenance::catchUp(); // fallbacks when cron isn't running (B12, DEC-106)

        // Upload disk usage for the Super admin (B6): keeps an eye on the Basic plan's disk limit
        $usage = $area === 'admin' && auth()->user()->isSuperAdmin() ? DiskUsage::summary() : null;

        return view('staff.dashboard', ['area' => $area, 'usage' => $usage]);
    }
}
