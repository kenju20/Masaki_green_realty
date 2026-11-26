<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves the React public site for every public page address (F15, DEC-047).
 *
 * `npm run build:release` puts the built page at resources/spa/index.html.
 * Known page addresses get status 200; anything else gets the same page with
 * status 404, so React shows "Page not found" and search engines skip it.
 */
class SpaController extends Controller
{
    /** Page addresses the React site has (src/App.jsx). Keep in step with it. */
    public const PAGES = [
        '#^$#',
        '#^(properties|compare|saved|services|about|insights|faq|contact|privacy|terms|cookies)$#',
        '#^property/[a-z0-9-]+$#',
        '#^insights/[a-z0-9-]+$#',
    ];

    /** Areas that are never the React site: their unknown addresses get a plain 404. */
    public const NOT_SPA = '#^(api|admin|agent|up|reset-password)(/|$)#';

    public static function shellPath(): string
    {
        return resource_path('spa/index.html');
    }

    public function __invoke(Request $request): Response
    {
        $path = trim($request->path(), '/');

        if (preg_match(self::NOT_SPA, $path)) {
            abort(404);
        }

        $shell = self::shellPath();
        if (! is_file($shell)) {
            abort(503, 'The public site has not been built. Run npm run build:release.');
        }

        $known = false;
        foreach (self::PAGES as $pattern) {
            if (preg_match($pattern, $path)) {
                $known = true;
                break;
            }
        }

        return response(file_get_contents($shell), $known ? 200 : 404)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }
}
