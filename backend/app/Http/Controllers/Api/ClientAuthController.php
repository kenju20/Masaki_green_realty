<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

/**
 * Client accounts for the React site (DEC-016, DEC-033): register, sign in, sign out,
 * forgot/reset password, verify email, view and edit profile. Nothing else (no saved
 * searches or enquiry history). Cookie sessions through Laravel Sanctum (same domain).
 */
class ClientAuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
            'accept_privacy' => ['accepted'],    // PDPA 2022 consent (DEC-055)
        ]);

        $user = new User(collect($data)->only('name', 'email', 'phone', 'password')->all());
        $user->forceFill(['role' => 'client', 'status' => 'active'])->save();
        event(new Registered($user));    // sends the verification email

        return response()->json(['message' => __('Account created. Please check your email to verify your address before signing in.')], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);

        $key = 'client-login|'.Str::lower($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => __('Too many sign-in attempts. Please try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();
        $valid = $user && $user->isClient() && $user->isActive() && $user->password && Hash::check($credentials['password'], $user->password);
        if (! $valid) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('These details do not match a client account.')]);
        }
        RateLimiter::clear($key);

        if (! $user->hasVerifiedEmail()) {
            return response()->json(['message' => __('Please verify your email address first. We can send the link again.'), 'needs_verification' => true], 403);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return response()->json(['user' => $this->profile($user)]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => __('Signed out.')]);
    }

    /**
     * Who is signed in, for the React header (F20). Always 200 so a visitor who isn't
     * signed in doesn't cause an error in the browser; only clients count here.
     */
    public function session(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user();

        return response()->json(['user' => $user && $user->isClient() && $user->isActive() ? $this->profile($user) : null]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->profile($request->user())]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $emailChanged = $data['email'] !== $user->email;
        $user->fill($data);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();
        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json(['user' => $this->profile($user), 'email_verification_sent' => $emailChanged]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);
        $request->user()->forceFill(['password' => $request->string('password')])->save();

        return response()->json(['message' => __('Password changed.')]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $request->string('email'))->first();
        if ($user && $user->isClient() && $user->isActive()) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return response()->json(['message' => __('If that email belongs to an account, we have sent a link to reset the password.')]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            },
        );
        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => __('Your password has been reset. Please sign in.')]);
    }

    /** The link in the verification email (signed). Works without being signed in. */
    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->to(rtrim(config('app.url'), '/').'/account?verified=1');
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $user = User::where('email', $request->string('email'))->first();
        if ($user && $user->isClient() && ! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json(['message' => __('If that account needs verifying, we have sent a new link.')]);
    }

    private function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'email_verified' => $user->hasVerifiedEmail(),
        ];
    }
}
