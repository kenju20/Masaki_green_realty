<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only for signed-in, active users with one of the given roles.
 * Usage: ->middleware('role:super_admin,admin')
 * A suspended staff member is signed out on their next click (B15, DEC-117).
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user && ! $user->isActive() && ! $request->expectsJson()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route(in_array('agent', $roles, true) ? 'agent.login' : 'admin.login')
                ->withErrors(['email' => __('This account can no longer sign in. Contact Masaki Green Realty if you think this is a mistake.')]);
        }

        if (! $user || ! $user->isActive() || ! in_array($user->role, $roles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
