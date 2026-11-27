<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SecurityHeaders;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\InsightController;
use App\Http\Controllers\Api\SettingsController as ApiSettingsController;
use App\Support\Locales;
use App\Support\Seo\Seo;
use App\Support\Seo\SeoPage;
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
        // Server-made SEO for database pages (B14, DEC-116): unknown articles and listings are 404,
        // listings that were archived or deleted are 410 "gone"
        $seo = $known && $locale === Locales::default() ? Seo::for($path) : null;
        $status = 200;
        if ($seo && $seo->status === 404) {
            $known = false;
            $seo = null;
        } elseif ($seo) {
            $status = $seo->status;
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
            $html = $at === false ? $html : substr_replace($html, '<script nonce="'.SecurityHeaders::nonce().'">window.__MGR_DATA__='.$json.'</script>', $at, 0);
        }

        if ($known) {
            $html = self::applySeo($html, $seo, ! $usePrerendered);
        }

        return response($html, $known ? $status : 404)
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

    /**
     * Title, description, canonical, share tags, robots and structured data in the head; readable
     * content in #root for shell pages (React replaces it on start, see src/main.jsx). B14, DEC-031.
     */
    public static function applySeo(string $html, ?SeoPage $seo, bool $isShell): string
    {
        $json = fn ($d) => json_encode($d, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $ld = array_merge([Seo::organization()], $seo?->jsonLd ?? []);
        $scripts = implode('', array_map(fn ($d) => '<script type="application/ld+json">'.$json($d).'</script>', $ld));

        if ($seo) {
            $title = e($seo->title);
            $desc = e((string) $seo->description);
            $set = function (string $pattern, string $tag) use (&$html) {
                $html = preg_match($pattern, $html) ? preg_replace_callback($pattern, fn () => $tag, $html, 1) : $html;
            };
            $set('#<title>.*?</title>#s', "<title>{$title}</title>");
            $set('#<meta property="og:title"[^>]*>#', "<meta property=\"og:title\" content=\"{$title}\" />");
            $set('#<meta property="og:type"[^>]*>#', '<meta property="og:type" content="'.e($seo->type === 'product' ? 'website' : $seo->type).'" />');
            if ($seo->description) {
                $set('#<meta name="description"[^>]*>#', "<meta name=\"description\" content=\"{$desc}\" />");
                $set('#<meta property="og:description"[^>]*>#', "<meta property=\"og:description\" content=\"{$desc}\" />");
            }
            if ($seo->image) {
                $img = e($seo->image);
                $set('#<meta property="og:image" [^>]*>#', "<meta property=\"og:image\" content=\"{$img}\" />");
                $set('#<meta name="twitter:image"[^>]*>#', "<meta name=\"twitter:image\" content=\"{$img}\" />");
                $set('#<meta property="og:image:alt"[^>]*>#', '<meta property="og:image:alt" content="'.e((string) $seo->imageAlt).'" />');
                if ($seo->image !== Seo::defaultImage()) { // the real size isn't known: leave it out
                    $html = preg_replace('#\s*<meta property="og:image:(width|height)"[^>]*>#', '', $html);
                }
            }
            if ($seo->canonical) {
                $set('#<link rel="canonical"[^>]*>#', '<link rel="canonical" href="'.e($seo->canonical).'" /><meta property="og:url" content="'.e($seo->canonical).'" />');
            }
            $set('#<meta name="robots"[^>]*>#', '<meta name="robots" content="'.($seo->index ? 'index, follow' : 'noindex, follow').'" />');
        }
        $at = stripos($html, '</head>');
        $html = $at === false ? $html : substr_replace($html, $scripts, $at, 0);

        if ($seo?->html && $isShell) {
            $html = preg_replace_callback('#<div id="root"></div>#', fn () => '<div id="root" data-server="seo"><main class="container section seo-content">'.$seo->html.'</main></div>', $html, 1);
        }

        return $html;
    }
}
