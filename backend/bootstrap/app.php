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
        // Upload bigger than the hosting's post_max_size (DEC-125): PHP drops the whole form before
        // Laravel sees it, so there is no session to flash to. Say so in plain words instead of an
        // error page: JSON for the progress-bar forms, otherwise back to the page with a flag.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, Request $request) {
            if ($request->is('api/*')) {
                return null;
            }
            $limit = \App\Support\UploadLimits::mb(\App\Support\UploadLimits::serverPostBytes());
            if ($request->expectsJson()) {
                return response()->json(['message' => 'This upload is too large for the server (limit '.$limit.' in total). Choose a smaller file, or fewer photos at a time.'], 413);
            }
            $back = (string) $request->headers->get('referer');
            $back = $back !== '' && parse_url($back, PHP_URL_HOST) === $request->getHost() ? $back : url($request->is('agent/*') ? '/agent' : '/admin');
            $back = preg_replace('/([?&])upload_error=[^&#]*&?/', '$1', strtok($back, '#'));

            return redirect(rtrim($back, '?&').(str_contains($back, '?') ? '&' : '?').'upload_error=too_large#photos');
        });
        // One plain-words error shape for the API, never internal details (B17, DEC-119)
        $exceptions->render(fn (Throwable $e, Request $request) => \App\Exceptions\ApiErrors::render($e, $request));
    })->create();
