<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // React (same domain) uses cookie sessions for the API through Sanctum
        $middleware->statefulApi();
        // API language from ?lang= (B9, DEC-107)
        $middleware->api(append: [\App\Http\Middleware\SetApiLocale::class]);
        $middleware->alias(['role' => \App\Http\Middleware\EnsureRole::class]);
        // Check the role before looking up records, so outsiders get "not allowed", never a hint
        // about which records exist (B18)
        $middleware->prependToPriorityList(\Illuminate\Routing\Middleware\SubstituteBindings::class, \App\Http\Middleware\EnsureRole::class);
        // Browser protection headers and the content security policy on every answer (B18, DEC-120)
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // A changed password signs the account out on every other device (B15, DEC-117)
        $middleware->web(append: [\Illuminate\Session\Middleware\AuthenticateSession::class]);

        // Not signed in: agents go to /agent/login, everyone else to /admin/login
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('agent', 'agent/*')
            ? route('agent.login')
            : route('admin.login'));

        // Already signed in and opening a sign-in page: go to your own dashboard
        $middleware->redirectUsersTo(function (Request $request) {
            $user = $request->user();

            return match (true) {
                $user?->isAdmin() => route('admin.dashboard'),
                $user?->isAgent() => route('agent.dashboard'),
                default => rtrim(config('app.url'), '/').'/account',
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // A staff upload bigger than PHP's post_max_size (B22, DEC-125): PHP drops the whole form
        // before Laravel starts the session, so nothing can be flashed. Say it in plain words, never
        // Laravel's error page: 413 JSON for the progress-bar form, otherwise back to the page with
        // ?upload_error=too_large (listings/_media.blade.php shows the message).
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            if ($request->is('api/*')) {
                return null;
            }
            $limit = \App\Support\UploadLimits::mb(\App\Support\UploadLimits::serverPostBytes());
            if ($request->expectsJson()) {
                return response()->json(['message' => 'That upload was too large for the server (limit '.$limit.' in total), so nothing was saved.'], 413);
            }
            $back = (string) $request->headers->get('referer');
            if ($back === '' || parse_url($back, PHP_URL_HOST) !== $request->getHost()) {
                $back = url($request->is('agent', 'agent/*') ? '/agent' : '/admin');
            }
            $back = strtok($back, '#');
            $back = rtrim((string) preg_replace('/([?&])upload_error=[^&]*(&|$)/', '$1', $back), '?&');

            return redirect($back.(str_contains($back, '?') ? '&' : '?').'upload_error=too_large');
        });
        // One plain-words error shape for the API, never internal details (B17, DEC-119)
        $exceptions->render(fn (Throwable $e, Request $request) => \App\Exceptions\ApiErrors::render($e, $request));
    })->create();
