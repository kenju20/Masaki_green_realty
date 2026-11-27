<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser protection headers on every answer (B18, DEC-120).
 * Pages get a content security policy: scripts, styles, pictures and requests come from this
 * site only. The one inline script (the page's embedded data, F26a) carries this request's nonce.
 */
class SecurityHeaders
{
    public static function nonce(): string
    {
        if (! app()->bound('csp.nonce')) {
            app()->instance('csp.nonce', base64_encode(random_bytes(16)));
        }

        return app('csp.nonce');
    }

    public static function policy(string $nonce): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self' 'unsafe-inline'", // style="" attributes in pages; no script can run from them
            "img-src 'self' data: blob:",       // blob: previews of photos chosen in forms
            "media-src 'self' blob:",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-src 'none'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
    }

    public function handle(Request $request, Closure $next): Response
    {
        app()->instance('csp.nonce', base64_encode(random_bytes(16))); // a new one for every request
        $nonce = self::nonce();
        $response = $next($request);
        $h = $response->headers;

        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('X-Frame-Options', 'SAMEORIGIN');
        $h->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $h->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        if ($request->isSecure() && app()->isProduction()) {
            $h->set('Strict-Transport-Security', 'max-age=31536000'); // https only, one year
        }
        if (str_contains((string) $h->get('Content-Type'), 'text/html')) {
            $h->set('Content-Security-Policy', self::policy($nonce));
        }

        return $response;
    }
}
