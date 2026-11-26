<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets a request through only for signed-in, active users with one of the given roles.
 * Usage: ->middleware('role:super_admin,admin')
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive() || ! in_array($user->role, $roles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
