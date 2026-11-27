<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->definePermissions();

        // Company details from Super admin > Settings (B13c, DEC-113)
        Setting::applyToConfig();

        // Passwords: at least 10 characters (B3)
        Password::defaults(fn () => Password::min(10));

        // Reset links: staff reset on the Laravel page, clients on the React account page (F20)
        ResetPassword::createUrlUsing(function (User $user, string $token) {
            $query = http_build_query(['token' => $token, 'email' => $user->email]);

            return $user->isClient()
                ? rtrim(config('app.url'), '/').'/account/reset-password?'.$query
                : route('password.reset', ['token' => $token, 'email' => $user->email]);
        });

        // Verification links go to the API, which then redirects to the React account page
        VerifyEmail::createUrlUsing(fn (User $user) => URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
        ));
    }

    /**
     * Who may do what (DEC-015, DEC-016, DEC-028). Checked everywhere through Gate / @can /
     * the "can:" middleware. Listing and lead rules for a specific record are added as
     * policies with their models (B5, B10), using the same role helpers.
     */
    private function definePermissions(): void
    {
        // Super admin only (DEC-028)
        foreach (['manage-admin-users', 'manage-settings', 'delete-permanently', 'handle-personal-data'] as $ability) {
            Gate::define($ability, fn (User $user) => $user->isActive() && $user->isSuperAdmin());
        }

        // Super admin and Admin (DEC-028: Admin handles everything else)
        foreach (['manage-agents', 'approve-listings', 'view-all-leads', 'manage-content'] as $ability) {
            Gate::define($ability, fn (User $user) => $user->isActive() && $user->isAdmin());
        }

        // Staff with their own listings and leads: agents (own only) plus admins
        Gate::define('manage-own-listings', fn (User $user) => $user->isActive() && ($user->isAdmin() || $user->isAgent()));

        // Everyone signed in and active may edit their own profile (DEC-033)
        Gate::define('edit-own-profile', fn (User $user) => $user->isActive());
    }
}
