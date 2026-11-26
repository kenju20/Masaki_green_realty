<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** API language from ?lang= (B9, DEC-107); content falls back to English where a translation is missing. */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = Locales::fromRequest($request);
        app()->setLocale($locale);
        $response = $next($request);
        $response->headers->set('Content-Language', $locale);

        return $response;
    }
}
