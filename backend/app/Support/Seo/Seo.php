<?php

namespace App\Support\Seo;

use App\Models\BlogPost;
use App\Models\FaqGroup;
use App\Models\Page;
use App\Models\Property;
use App\Support\ArticleText;
use App\Support\PropertyPresenter;
use App\Support\PublicListings;

/**
 * Server-made SEO for the pages whose content lives in the database (B14; DEC-031, DEC-047,
 * DEC-054, DEC-114, DEC-116): property pages, Insights, FAQ and the legal pages. Pre-built pages
 * (Home, About…) keep the titles React wrote at release time and only get the company data.
 * Every value is escaped; structured data is JSON with "<" escaped.
 */
class Seo
{
    public static function url(string $path = ''): string
    {
        return rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public static function defaultImage(): string
    {
        return self::url('images/brand/og-image-1200x630.jpg');
    }

    /** The company as a real estate agency, on every page (from Settings, DEC-113). */
    public static function organization(): array
    {
        $c = config('company');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateAgent',
            '@id' => self::url('#organization'),
            'name' => $c['name'],
            'legalName' => $c['legal_name'],
            'url' => self::url(),
            'logo' => self::url('images/brand/masaki-logo-email-320w.png'),
            'image' => self::defaultImage(),
            'telephone' => $c['phone'],
            'email' => $c['email'],
            'address' => ['@type' => 'PostalAddress', 'streetAddress' => $c['address'], 'addressLocality' => 'Dar es Salaam', 'addressCountry' => 'TZ'],
            'areaServed' => ['@type' => 'Country', 'name' => 'Tanzania'],
            'sameAs' => array_values(array_filter((array) ($c['social'] ?? []))) ?: null,
        ]);
    }

    /** SEO for a database page, or null for pages React pre-built. */
    public static function for(string $path): ?SeoPage
    {
        return match (true) {
            (bool) preg_match('#^property/([a-z0-9-]+)$#', $path, $m) => self::property($m[1]),
            (bool) preg_match('#^insights/([a-z0-9-]+)$#', $path, $m) => self::article($m[1]),
            $path === 'insights' => self::insights(),
            $path === 'faq' => self::faq(),
            in_array($path, ['privacy', 'terms', 'cookies'], true) => self::legal($path),
            default => null,
        };
    }

    private static function title(string $t): string
    {
        return $t.' | '.config('company.name');
    }

    private static function breadcrumbs(array $items): array
    {
        return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_map(
            fn ($it, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it[0], 'item' => self::url($it[1])], $items, array_keys($items))];
    }

    private static function crumbsHtml(array $items): string
    {
        return '<nav aria-label="Breadcrumb"><ol>'.implode('', array_map(fn ($it) => '<li><a href="'.e(self::url($it[1])).'">'.e($it[0]).'</a></li>', $items)).'</ol></nav>';
    }

    private static function blocksHtml(array $blocks, string $h = 'h2'): string
    {
        return implode('', array_map(fn ($b) => isset($b['h']) ? "<{$h}>".e($b['h'])."</{$h}>"
            : (isset($b['list']) ? '<ul>'.implode('', array_map(fn ($i) => '<li>'.e($i).'</li>', $b['list'])).'</ul>' : '<p>'.e($b['p'] ?? '').'</p>'), $blocks));
    }

    /** Share tags and structured data need full addresses (an uploads address set without the domain still works). */
    public static function abs(?string $url): ?string
    {
        return $url && str_starts_with($url, '/') && ! str_starts_with($url, '//') ? self::url($url) : $url;
    }

    public static function money(float $amount, string $currency): string
    {
        return $currency.' '.number_format($amount);
    }

    /** "TZS 450,000,000 (≈ USD 168,000)" or "Price on request"; rent adds "/ month". */
    public static function priceText(Property $p): string
    {
        $price = PropertyPresenter::price($p);
        if ($price['on_request']) {
            return 'Price on request';
        }
        $per = $p->transaction === 'rent' ? ' / '.($p->rent_term ?: 'month') : '';
        $text = ($price['display']['code'] === 'from' ? 'From ' : '').self::money($price['amount'], $price['currency']).$per;

        return $price['approx'] ? $text.' (≈ '.self::money($price['approx']['amount'], $price['approx']['currency']).$per.')' : $text;
    }

    private static function property(string $slug): SeoPage
    {
        $p = Property::public()->where('slug', $slug)->with([...PropertyPresenter::CARD_WITH, 'amenities'])->first();
        if (! $p) {
            return self::goneProperty($slug);
        }
        $t = $p->text();
        $area = $p->location?->area;
        $tx = $p->transaction === 'rent' ? 'for rent' : 'for sale';
        $price = PropertyPresenter::price($p);
        $cover = $p->images->firstWhere('is_cover', true) ?? $p->images->first();
        $facts = array_filter([
            $p->bedrooms ? $p->bedrooms.' bedroom'.($p->bedrooms > 1 ? 's' : '') : null,
            $p->bathrooms ? $p->bathrooms.' bathroom'.($p->bathrooms > 1 ? 's' : '') : null,
            $p->size_m2 ? number_format((float) $p->size_m2).' m² building' : null,
            $p->land_m2 ? number_format((float) $p->land_m2).' m² land' : null,
        ]);
        $description = $p->meta_description ?: ($t?->short_description
            ?: trim(($p->category?->name ?? 'Property')." {$tx} in {$area}. ".implode(', ', $facts).'. '.self::priceText($p).'.'));
        $closed = in_array($p->availability, ['sold', 'rented', 'unavailable'], true);
        $url = self::url("property/{$p->slug}");
        $crumbs = [['Home', ''], ['Properties', 'properties'], [$t?->title ?? $p->reference, "property/{$p->slug}"]];

        $listing = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => $t?->title ?? $p->reference,
            'description' => $t?->short_description ?: $description,
            'url' => $url,
            'identifier' => $p->reference,
            'datePosted' => $p->published_at?->toIso8601String(),
            'image' => $p->images->take(6)->map(fn ($i) => self::abs($i->url(1600)))->values()->all() ?: null,
            'offers' => $price['on_request'] ? null : [
                '@type' => 'Offer', 'price' => $price['amount'], 'priceCurrency' => $price['currency'],
                'businessFunction' => $p->transaction === 'rent' ? 'http://purl.org/goodrelations/v1#LeaseOut' : 'http://purl.org/goodrelations/v1#Sell',
                'availability' => $closed ? 'https://schema.org/SoldOut' : 'https://schema.org/InStock',
                'seller' => ['@id' => self::url('#organization')],
            ],
            'contentLocation' => ['@type' => 'Place', 'name' => $area, 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $area, 'addressRegion' => $p->location?->region, 'addressCountry' => 'TZ']],
        ]);

        $html = self::crumbsHtml($crumbs).'<article><h1>'.e($t?->title ?? $p->reference).'</h1>'
            .'<p>'.e(ucfirst($tx).' · '.$area.($p->location?->city ? ', '.$p->location->city : '').' · Ref '.$p->reference).'</p>'
            .($closed ? '<p><strong>'.e(Property::AVAILABILITY[$p->availability]).'</strong></p>' : '')
            .'<p>'.e(self::priceText($p)).'</p>'
            .($facts ? '<ul>'.implode('', array_map(fn ($f) => '<li>'.e($f).'</li>', $facts)).'</ul>' : '')
            .($t?->description ? implode('', array_map(fn ($para) => '<p>'.e(trim($para)).'</p>', array_filter(preg_split('/\R{2,}/', $t->description)))) : ($t?->short_description ? '<p>'.e($t->short_description).'</p>' : ''))
            .($p->amenities->isNotEmpty() ? '<h2>Features</h2><ul>'.$p->amenities->map(fn ($a) => '<li>'.e($a->name).'</li>')->implode('').'</ul>' : '')
            .($cover ? '<img src="'.e($cover->url(1600)).'" alt="'.e($cover->alt ?: ($t?->title ?? $p->reference)).'" width="'.(int) $cover->width.'" height="'.(int) $cover->height.'">' : '')
            .'<p><a href="'.e(self::url('contact')).'">Enquire about this property</a></p></article>';

        return new SeoPage(
            title: self::title($p->meta_title ?: ($t?->title ?? $p->reference)),
            description: mb_strimwidth($description, 0, 300, '…'),
            canonical: $url,
            image: $cover ? self::abs($cover->url(1600)) : self::defaultImage(),
            imageAlt: $cover?->alt ?: ($t?->title ?? $p->reference),
            type: 'product',
            index: ! $closed, // sold, rented, unavailable: kept for visitors, out of search (DEC-116)
            jsonLd: [$listing, self::breadcrumbs($crumbs)],
            html: $html,
        );
    }

    /** Archived or deleted after being published: "gone" (410) with similar listings; never existed: 404 (DEC-116). */
    private static function goneProperty(string $slug): SeoPage
    {
        $old = Property::withTrashed()->where('slug', $slug)->whereNotNull('published_at')
            ->where(fn ($q) => $q->where('publication', 'archived')->orWhereNotNull('deleted_at'))->with('location')->first();
        if (! $old) {
            return new SeoPage(title: self::title('Property not found'), index: false, status: 404);
        }
        $similar = PublicListings::similar($old)->map(fn ($x) => '<li><a href="'.e(self::url("property/{$x->slug}")).'">'.e($x->title()).'</a></li>')->implode('');

        return new SeoPage(
            title: self::title('This property is no longer listed'),
            description: 'This property is no longer listed with '.config('company.name').'. See similar properties.',
            index: false,
            html: '<h1>This property is no longer listed</h1>'.($similar ? '<h2>Similar properties</h2><ul>'.$similar.'</ul>' : '').'<p><a href="'.e(self::url('properties')).'">Browse all properties</a></p>',
            status: 410,
        );
    }

    private static function article(string $slug): SeoPage
    {
        $a = BlogPost::public()->where('slug', $slug)->with('category', 'tags')->first();
        if (! $a) {
            return new SeoPage(title: self::title('Article not found'), index: false, status: 404);
        }
        $url = self::url("insights/{$a->slug}");
        $crumbs = [['Home', ''], ['Insights', 'insights'], [$a->title, "insights/{$a->slug}"]];
        $publisher = ['@type' => 'Organization', 'name' => config('company.name'), 'logo' => ['@type' => 'ImageObject', 'url' => self::url('images/brand/masaki-logo-email-320w.png')]];

        return new SeoPage(
            title: self::title($a->meta_title ?: $a->title),
            description: $a->meta_description ?: $a->summary,
            canonical: $url,
            image: self::abs($a->coverUrl(1600)) ?? self::defaultImage(),
            imageAlt: $a->title,
            type: 'article',
            jsonLd: [array_filter([
                '@context' => 'https://schema.org', '@type' => 'Article', 'headline' => mb_substr($a->title, 0, 110),
                'description' => $a->summary, 'image' => self::abs($a->coverUrl(1600)) ?? self::defaultImage(), 'url' => $url,
                'datePublished' => $a->published_at?->toIso8601String(), 'dateModified' => $a->updated_at?->toIso8601String(),
                'author' => $publisher, 'publisher' => $publisher, 'articleSection' => $a->category?->name,
                'keywords' => $a->tags->pluck('name')->implode(', ') ?: null, 'mainEntityOfPage' => $url,
            ]), self::breadcrumbs($crumbs)],
            html: self::crumbsHtml($crumbs).'<article><h1>'.e($a->title).'</h1><p>'.e(($a->category?->name ?? 'Insights').' · '.$a->published_at?->timezone(config('app.timezone'))->format('j F Y')).'</p>'
                .($a->summary ? '<p>'.e($a->summary).'</p>' : '').self::blocksHtml($a->blocks()).'</article>',
        );
    }

    private static function insights(): SeoPage
    {
        $posts = BlogPost::public()->with('category')->orderByDesc('published_at')->limit(50)->get();
        $list = $posts->map(fn ($a) => '<li><a href="'.e(self::url("insights/{$a->slug}")).'">'.e($a->title).'</a>'.($a->summary ? ' <span>'.e($a->summary).'</span>' : '').'</li>')->implode('');

        return new SeoPage(
            title: self::title('Insights'),
            description: 'Guides on buying, renting, property management and investment in Tanzania.',
            canonical: self::url('insights'),
            jsonLd: [self::breadcrumbs([['Home', ''], ['Insights', 'insights']])],
            html: '<h1>Property insights and guides</h1>'.($list ? '<ul>'.$list.'</ul>' : '<p>Articles coming soon.</p>'),
        );
    }

    private static function faq(): SeoPage
    {
        $groups = FaqGroup::where('is_active', true)->with(['faqs' => fn ($q) => $q->where('is_published', true)])->orderBy('sort_order')->orderBy('id')->get();
        $items = $groups->flatMap->faqs;
        $html = '<h1>Frequently asked questions</h1>'.$groups->filter(fn ($g) => $g->faqs->isNotEmpty())->map(fn ($g) => '<h2>'.e($g->name).'</h2>'
            .($g->note ? '<p>'.e($g->note).'</p>' : '').'<dl>'.$g->faqs->map(fn ($f) => '<dt>'.e($f->question).'</dt><dd>'.self::blocksHtml(ArticleText::toBlocks($f->answer), 'h3').'</dd>')->implode('').'</dl>')->implode('');

        return new SeoPage(
            title: self::title('Frequently Asked Questions'),
            description: 'Answers to common questions about buying, renting and investing in property in Tanzania, including guidance for international buyers and tenants.',
            canonical: self::url('faq'),
            jsonLd: array_values(array_filter([$items->isEmpty() ? null : [
                '@context' => 'https://schema.org', '@type' => 'FAQPage',
                'mainEntity' => $items->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f->publicData()['a']]])->values()->all(),
            ], self::breadcrumbs([['Home', ''], ['FAQ', 'faq']])])),
            html: $html,
        );
    }

    private static function legal(string $key): SeoPage
    {
        $page = Page::with('translations')->where('key', $key)->first();
        $d = $page?->text() ? $page->publicData() : null;
        $title = $d['title'] ?? Page::LEGAL[$key];

        return new SeoPage(
            title: self::title($title),
            description: $d['seo']['description'] ?? ($d['intro'] ?? null),
            canonical: self::url($key),
            jsonLd: [self::breadcrumbs([['Home', ''], [$title, $key]])],
            html: $d ? '<h1>'.e($title).'</h1>'.($d['updated'] ? '<p>Last updated '.e($d['updated']).'</p>' : '').($d['intro'] ? '<p>'.e($d['intro']).'</p>' : '')
                .implode('', array_map(fn ($s) => '<h2>'.e($s['title']).'</h2>'.self::blocksHtml($s['body'], 'h3'), $d['sections'])) : null,
        );
    }
}
