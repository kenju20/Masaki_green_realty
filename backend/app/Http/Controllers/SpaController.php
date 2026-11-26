<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\InsightController;
use App\Http\Controllers\Api\SettingsController as ApiSettingsController;
use App\Models\BlogPost;
use App\Support\Locales;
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
        '#^newsletter/(confirmed|unsubscribe)$#', // newsletter results (F24)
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

        // Other languages live under a prefix, e.g. /sw/properties (B9, DEC-107). English keeps
        // today's addresses. Until the React pages are translated they get the shell, not the
        // English pre-rendered page. A prefix for a language that isn't switched on is a 404.
        $locale = Locales::default();
        if (preg_match('#^([a-z]{2})(?:/(.*))?$#', $path, $m) && Locales::isActive($m[1]) && $m[1] !== Locales::default()) {
            $locale = $m[1];
            $path = $m[2] ?? '';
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
        // An article that isn't published (or doesn't exist) is "not found" (F26a)
        if ($known && preg_match('#^insights/([a-z0-9-]+)$#', $path, $m) && ! BlogPost::public()->where('slug', $m[1])->exists()) {
            $known = false;
        }

        $usePrerendered = $known && $locale === Locales::default() && $request->getQueryString() === null && is_file(self::prerenderedPath($path));
        $page = $usePrerendered ? self::prerenderedPath($path) : $shell;
        $html = file_get_contents($page);

        // The "needs JavaScript" message with the company details from Settings (F26b)
        if ($known) {
            $c = config('company');
            $msg = e("This website needs JavaScript enabled. Contact {$c['name']} on {$c['phone']} or {$c['email']}.");
            $html = preg_replace_callback('#<noscript>.*?</noscript>#s', fn () => "<noscript>{$msg}</noscript>", $html, 1);
        }

        // Content from the database the page needs, put into the page so it shows at once (F26a)
        if ($known && ($data = self::initialData($path))) {
            $json = json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $at = stripos($html, '</head>');
            $html = $at === false ? $html : substr_replace($html, '<script>window.__MGR_DATA__='.$json.'</script>', $at, 0);
        }

        return response($html, $known ? 200 : 404)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('Content-Language', $locale)
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    /**
     * The API answers a page asks for first, keyed exactly like the React useApi requests
     * ('/faq?', '/insights?per_page=50'), so the page needs no request after loading (F26a),
     * plus the company details on every page (F26b).
     *
     * @return array<string, mixed>
     */
    public static function initialData(string $path): array
    {
        $insights = fn (int $n) => app(InsightController::class)->index(Request::create('/api/insights', 'GET', ['per_page' => $n]))->getData(true);
        $content = app(ContentController::class);
        // Company details from Settings on every page (F26b, DEC-115)
        $settings = ['/settings?' => app(ApiSettingsController::class)->show()->getData(true)];

        return $settings + match (true) {
            $path === '' => ['/insights?per_page=3' => $insights(3)],
            $path === 'insights' => ['/insights?per_page=50' => $insights(50)],
            (bool) preg_match('#^insights/([a-z0-9-]+)$#', $path, $m) => [
                "/insights/{$m[1]}?" => app(InsightController::class)->show($m[1])->getData(true),
                '/insights?per_page=50' => $insights(50),
            ],
            $path === 'faq' => ['/faq?' => $content->faq()->getData(true)],
            in_array($path, ['privacy', 'terms', 'cookies'], true) => self::safe(fn () => ["/pages/{$path}?" => $content->page($path)->getData(true)]),
            $path === 'about' => ['/team?' => $content->team()->getData(true)],
            default => [],
        };
    }

    /** A missing legal page (e.g. before content.sql is imported): no data, React shows its error and Try again. */
    private static function safe(callable $f): array
    {
        try {
            return $f();
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException) {
            return [];
        }
    }
}
