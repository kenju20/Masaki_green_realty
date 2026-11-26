<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Serves the React public site for every public page address (F15, DEC-047).
 *
 * `npm run build:release` puts the page shell at resources/spa/index.html and a
 * finished (pre-rendered) page per public address under resources/spa/pages/ (F16).
 * Known page addresses get their finished page, or the shell if there is none, with
 * status 200; anything else gets the shell with status 404, so React shows
 * "Page not found" and search engines skip it.
 */
class SpaController extends Controller
{
    /** Page addresses the React site has (src/App.jsx). Keep in step with it. */
    public const PAGES = [
        '#^$#',
        '#^(properties|compare|saved|services|about|insights|faq|contact|privacy|terms|cookies)$#',
        '#^property/[a-z0-9-]+$#',
        '#^insights/[a-z0-9-]+$#',
        '#^account(/(login|register|forgot-password|reset-password))?$#', // client accounts (F20)
        '#^become-an-agent(/update/[0-9]+)?$#', // agent applications (F21)
    ];

    /** Areas that are never the React site: their unknown addresses get a plain 404. */
    public const NOT_SPA = '#^(api|admin|agent|up|reset-password)(/|$)#';

    /** Folder with the built site; tests point it at a temporary folder. */
    public static ?string $base = null;

    public static function shellPath(): string
    {
        return (self::$base ?? resource_path('spa')).'/index.html';
    }

    /** The pre-rendered page for a known address, e.g. pages/property/<slug>.html (F16). */
    public static function prerenderedPath(string $path): string
    {
        return (self::$base ?? resource_path('spa')).'/pages/'.($path === '' ? 'index' : $path).'.html';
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

        // $path only reaches here after matching PAGES (lowercase letters, digits, - and one /)
        // With a query (e.g. /properties?tx=rent) the finished page would show the wrong
        // results, so the shell is sent and React draws the page in the browser.
        $usePrerendered = $known && $request->getQueryString() === null && is_file(self::prerenderedPath($path));
        $page = $usePrerendered ? self::prerenderedPath($path) : $shell;

        return response(file_get_contents($page), $known ? 200 : 404)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }
}
