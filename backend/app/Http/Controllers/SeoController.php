<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use App\Models\Page;
use App\Models\Property;
use App\Support\Locales;
use App\Support\Seo\Seo;
use Illuminate\Http\Response;

/** robots.txt and sitemap.xml (B14; DEC-054, DEC-116). Made on request, so new listings appear at once. */
class SeoController extends Controller
{
    /** Live site: everything public, private areas out. Any other environment (test subdomain): nothing indexed. */
    public function robots(): Response
    {
        $lines = app()->environment('production')
            ? ['User-agent: *', 'Allow: /', 'Disallow: /admin', 'Disallow: /agent', 'Disallow: /api/', 'Disallow: /account', 'Disallow: /reset-password', 'Disallow: /newsletter/', '', 'Sitemap: '.Seo::url('sitemap.xml')]
            : ['# Not the live site: keep it out of search engines', 'User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * Main pages, available/reserved listings and published articles with their last-changed date.
     * Sold, rented and unavailable listings are left out (marked noindex, DEC-116). Other languages
     * get their own entries with alternates once switched on (B9, DEC-107).
     */
    public function sitemap(): Response
    {
        $urls = [];
        $add = function (string $path, $lastmod = null, string $freq = 'weekly', string $priority = '0.5') use (&$urls) {
            $urls[] = compact('path', 'lastmod', 'freq', 'priority');
        };
        foreach (['' => ['daily', '1.0'], 'properties' => ['daily', '0.9'], 'services' => ['monthly', '0.7'], 'about' => ['monthly', '0.6'],
            'insights' => ['weekly', '0.6'], 'faq' => ['monthly', '0.5'], 'contact' => ['yearly', '0.5'], 'become-an-agent' => ['yearly', '0.3']] as $path => [$f, $pr]) {
            $add($path, null, $f, $pr);
        }
        foreach (Page::whereIn('key', array_keys(Page::LEGAL))->whereHas('translations')->get() as $page) {
            $add($page->key, $page->updated_at, 'yearly', '0.2');
        }
        Property::public()->whereIn('availability', ['available', 'reserved'])->orderByDesc('published_at')
            ->get(['slug', 'updated_at'])->each(fn ($p) => $add("property/{$p->slug}", $p->updated_at, 'weekly', '0.8'));
        BlogPost::public()->orderByDesc('published_at')->get(['slug', 'updated_at'])->each(fn ($a) => $add("insights/{$a->slug}", $a->updated_at, 'monthly', '0.6'));

        $langs = Locales::active();
        $xml = ['<?xml version="1.0" encoding="UTF-8"?>', '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">'];
        foreach ($urls as $u) {
            foreach ($langs as $lang) {
                $loc = Seo::url(ltrim(Locales::prefix($lang).'/'.$u['path'], '/'));
                $xml[] = '  <url><loc>'.e($loc).'</loc>'
                    .($u['lastmod'] ? '<lastmod>'.$u['lastmod']->toAtomString().'</lastmod>' : '')
                    .'<changefreq>'.$u['freq'].'</changefreq><priority>'.$u['priority'].'</priority>'
                    .(count($langs) > 1 ? implode('', array_map(fn ($l) => '<xhtml:link rel="alternate" hreflang="'.$l.'" href="'.e(Seo::url(ltrim(Locales::prefix($l).'/'.$u['path'], '/'))).'"/>', $langs)) : '')
                    .'</url>';
            }
        }
        $xml[] = '</urlset>';

        return response(implode("\n", $xml)."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
