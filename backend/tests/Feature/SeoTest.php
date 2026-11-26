<?php

namespace Tests\Feature;

use App\Http\Controllers\SpaController;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Category;
use App\Models\ExchangeRate;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use App\Support\ExchangeRates;
use App\Support\Seo\SeoCheck;
use Database\Seeders\BlogCategorySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** SEO: page tags, structured data, readable pages, sitemap, robots, gone listings, checklist (B14, DEC-116). */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        config(['app.url' => 'https://masakigreenrealty.co.tz']);
        $this->seed([CategorySeeder::class, LocationSeeder::class, PriceDisplayOptionSeeder::class, BlogCategorySeeder::class]);
        SpaController::$base = sys_get_temp_dir().'/mgr-spa-b14-'.bin2hex(random_bytes(4));
        mkdir(SpaController::$base.'/pages', 0755, true);
        // the real page head, so every tag that is replaced is really there
        file_put_contents(SpaController::shellPath(), file_get_contents(base_path('../index.html')));
        ExchangeRates::forget();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(SpaController::$base);
        SpaController::$base = null;
        ExchangeRates::forget();
        parent::tearDown();
    }

    private function listing(array $o = []): Property
    {
        $o += ['title' => 'Listing '.(++$this->n), 'area' => 'Masaki', 'tx' => 'rent', 'price' => 2500, 'cur' => 'USD', 'opt' => 'fixed',
            'availability' => 'available', 'publication' => 'published', 'short' => null, 'description' => null];
        $p = Property::createWith([
            'category_id' => Category::where('slug', 'residential')->value('id'),
            'location_id' => Location::where('area', $o['area'])->value('id'),
            'transaction' => $o['tx'], 'rent_term' => $o['tx'] === 'rent' ? 'month' : null,
            'price' => $o['price'], 'currency' => $o['cur'],
            'price_display_option_id' => PriceDisplayOption::where('code', $o['opt'])->value('id'),
            'bedrooms' => 3, 'bathrooms' => 2, 'availability' => $o['availability'],
        ], ['title' => $o['title'], 'short_description' => $o['short'], 'description' => $o['description'], 'highlights' => []], [], null, User::factory()->create(), $o['publication']);
        $p->forceFill(['published_at' => $o['publication'] === 'draft' ? null : now()->subDays($this->n)])->save();

        return $p;
    }

    private function photos(Property $p, int $n, string $alt = 'Front of the house'): void
    {
        foreach (range(1, $n) as $i) {
            $img = new PropertyImage(['alt' => $i === 1 ? $alt : '']);
            $img->forceFill(['path' => "properties/{$p->id}/p{$i}-1600.webp", 'width' => 1600, 'height' => 1067, 'sort_order' => $i, 'is_cover' => $i === 1]);
            $p->images()->save($img);
        }
    }

    private function article(string $title, array $over = []): BlogPost
    {
        $post = new BlogPost(array_merge(['title' => $title, 'summary' => 'What tenants should check before signing.', 'body' => "Intro.\n\n## Part one\nText.", 'blog_category_id' => BlogCategory::value('id')], $over));
        $post->slug = BlogPost::uniqueSlug($title);
        $post->status = 'published';
        $post->published_at = now()->subDay();
        $post->save();

        return $post;
    }

    /** @return list<array> */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return array_map(fn ($j) => json_decode($j, true, flags: JSON_THROW_ON_ERROR), $m[1]);
    }

    private function meta(string $html, string $attr, string $name): ?string
    {
        return preg_match('#<meta '.$attr.'="'.preg_quote($name, '#').'" content="([^"]*)"#', $html, $m) ? html_entity_decode($m[1]) : null;
    }

    public function test_a_listing_page_has_its_own_tags_structured_data_and_readable_text(): void
    {
        ExchangeRate::forceCreate(['base' => 'USD', 'quote' => 'TZS', 'rate' => 2600, 'rate_date' => now()->toDateString(), 'source' => 'bot', 'fetched_at' => now()]);
        $p = $this->listing(['title' => '3 bedroom villa in Masaki', 'short' => 'Bright villa near the beach.', 'description' => "Big garden.\n\nQuiet street."]);
        $this->photos($p, 2);

        $html = $this->get("/property/{$p->slug}")->assertOk()->getContent();

        $this->assertStringContainsString('<title>3 bedroom villa in Masaki | Masaki Green Realty</title>', $html);
        $this->assertSame('Bright villa near the beach.', $this->meta($html, 'name', 'description'));
        $this->assertSame('3 bedroom villa in Masaki | Masaki Green Realty', $this->meta($html, 'property', 'og:title'));
        $this->assertMatchesRegularExpression("#^https://masakigreenrealty\\.co\\.tz/.*properties/{$p->id}/p1-1600\\.webp$#", $this->meta($html, 'property', 'og:image'));
        $this->assertSame('Front of the house', $this->meta($html, 'property', 'og:image:alt'));
        $this->assertNull($this->meta($html, 'property', 'og:image:width')); // the default image's size no longer applies
        $this->assertSame('index, follow', $this->meta($html, 'name', 'robots'));
        $this->assertStringContainsString('<link rel="canonical" href="https://masakigreenrealty.co.tz/property/'.$p->slug.'" />', $html);
        $this->assertSame(1, substr_count($html, '<link rel="canonical"'));

        $ld = collect($this->jsonLd($html))->keyBy('@type');
        $this->assertSame('Masaki Green Realty', $ld['RealEstateAgent']['name']);
        $this->assertSame('3 bedroom villa in Masaki', $ld['RealEstateListing']['name']);
        $this->assertSame(['@type' => 'Offer', 'price' => 2500, 'priceCurrency' => 'USD'], array_intersect_key($ld['RealEstateListing']['offers'], array_flip(['@type', 'price', 'priceCurrency'])));
        $this->assertSame('https://schema.org/InStock', $ld['RealEstateListing']['offers']['availability']);
        $this->assertSame('Masaki', $ld['RealEstateListing']['contentLocation']['address']['addressLocality']);
        $this->assertCount(3, $ld['BreadcrumbList']['itemListElement']);

        // readable without page code: title, price in both currencies, description
        $this->assertStringContainsString('<div id="root" data-server="seo">', $html);
        $this->assertStringContainsString('<h1>3 bedroom villa in Masaki</h1>', $html);
        $this->assertStringContainsString('USD 2,500 / month (≈ TZS 6,500,000 / month)', $html);
        $this->assertStringContainsString('<p>Quiet street.</p>', $html);
    }

    public function test_a_price_on_request_listing_shows_no_amount_anywhere(): void
    {
        $p = $this->listing(['price' => 987654, 'opt' => 'on_request']);
        $html = $this->get("/property/{$p->slug}")->assertOk()->getContent();
        $this->assertStringContainsString('Price on request', $html);
        $this->assertStringNotContainsString('987', $html);
        $this->assertArrayNotHasKey('offers', collect($this->jsonLd($html))->firstWhere('@type', 'RealEstateListing'));
    }

    public function test_sold_and_rented_pages_stay_online_but_are_not_indexed_or_in_the_sitemap(): void
    {
        $sold = $this->listing(['tx' => 'sale', 'availability' => 'sold']);
        $rented = $this->listing(['availability' => 'rented']);
        $open = $this->listing();
        $reserved = $this->listing(['availability' => 'reserved']);

        foreach ([$sold, $rented] as $p) {
            $html = $this->get("/property/{$p->slug}")->assertOk()->getContent();
            $this->assertSame('noindex, follow', $this->meta($html, 'name', 'robots'));
            $this->assertSame('https://schema.org/SoldOut', collect($this->jsonLd($html))->firstWhere('@type', 'RealEstateListing')['offers']['availability']);
        }
        $map = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString("/property/{$open->slug}</loc>", $map);
        $this->assertStringContainsString("/property/{$reserved->slug}</loc>", $map);
        $this->assertStringNotContainsString($sold->slug, $map);
        $this->assertStringNotContainsString($rented->slug, $map);
    }

    public function test_archived_and_deleted_listings_are_gone_with_similar_ones_and_drafts_stay_not_found(): void
    {
        $archived = $this->listing(['publication' => 'archived']);
        $deleted = $this->listing();
        $deleted->delete();
        $draft = $this->listing(['publication' => 'draft']);
        $similar = $this->listing(['title' => 'Another Masaki house']);

        foreach ([$archived, $deleted] as $p) {
            $res = $this->get("/property/{$p->slug}")->assertStatus(410);
            $this->assertSame('noindex, follow', $this->meta($res->getContent(), 'name', 'robots'));
            $res->assertSee('This property is no longer listed')->assertSee("/property/{$similar->slug}", false);
            $this->getJson("/api/properties/{$p->slug}")->assertStatus(410)->assertJsonPath('gone', true)
                ->assertJsonPath('similar.0.reference', $similar->reference);
        }
        // never published: nothing to say it existed
        $this->get("/property/{$draft->slug}")->assertNotFound()->assertDontSee($draft->title());
        $this->getJson("/api/properties/{$draft->slug}")->assertNotFound()->assertJsonMissingPath('gone');
        $this->get('/property/never-existed')->assertNotFound();
    }

    public function test_article_insights_faq_and_legal_pages_get_their_tags_and_structured_data(): void
    {
        $post = $this->article('What to check before renting in Dar es Salaam');
        $this->artisan('content:import-current')->assertSuccessful();

        $html = $this->get("/insights/{$post->slug}")->assertOk()->getContent();
        $this->assertStringContainsString('<title>What to check before renting in Dar es Salaam | Masaki Green Realty</title>', $html);
        $this->assertSame('article', $this->meta($html, 'property', 'og:type'));
        $article = collect($this->jsonLd($html))->firstWhere('@type', 'Article');
        $this->assertSame('What to check before renting in Dar es Salaam', $article['headline']);
        $this->assertStringContainsString('<h2>Part one</h2>', $html);

        $insights = $this->get('/insights')->assertOk()->getContent();
        $this->assertStringContainsString("/insights/{$post->slug}", $insights);

        $faq = collect($this->jsonLd($this->get('/faq')->assertOk()->getContent()))->firstWhere('@type', 'FAQPage');
        $this->assertNotEmpty($faq['mainEntity']);
        $this->assertSame('Question', $faq['mainEntity'][0]['@type']);

        $privacy = $this->get('/privacy')->assertOk()->getContent();
        $this->assertStringContainsString('<title>Privacy Policy | Masaki Green Realty</title>', $privacy);
        $this->assertStringContainsString('<link rel="canonical" href="https://masakigreenrealty.co.tz/privacy" />', $privacy);

        // unpublished articles stay hidden
        $draft = $this->article('A draft guide for later');
        $draft->forceFill(['status' => 'draft'])->save();
        $this->get("/insights/{$draft->slug}")->assertNotFound()->assertDontSee('A draft guide for later');
    }

    public function test_text_from_the_database_cannot_break_the_page(): void
    {
        $p = $this->listing(['title' => 'Villa </script><script>alert(1)</script> "quoted"', 'short' => 'Nice <b>place</b> & "garden"']);
        $html = $this->get("/property/{$p->slug}")->assertOk()->getContent();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('<b>place</b>', $html);
        $this->assertSame('Nice <b>place</b> & "garden"', $this->meta($html, 'name', 'description'));
        // structured data is still valid and keeps the text
        $this->assertSame('Villa </script><script>alert(1)</script> "quoted"', collect($this->jsonLd($html))->firstWhere('@type', 'RealEstateListing')['name']);
    }

    public function test_pages_that_need_page_code_keep_the_normal_page_and_get_the_organization(): void
    {
        $html = $this->get('/compare')->assertOk()->getContent();
        $this->assertStringContainsString('<div id="root"></div>', $html);
        $this->assertSame(['RealEstateAgent'], array_column($this->jsonLd($html), '@type'));
    }

    public function test_the_sitemap_lists_the_public_pages_listings_and_articles(): void
    {
        $post = $this->article('A guide for buyers in Tanzania');
        $draft = $this->listing(['publication' => 'draft']);
        $this->artisan('content:import-current')->assertSuccessful();

        $res = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string($res->getContent());
        $this->assertNotFalse($xml);
        $locs = [];
        foreach ($xml->url as $u) {
            $locs[] = (string) $u->loc;
        }
        foreach (['', 'properties', 'services', 'about', 'contact', 'insights', 'faq', 'privacy', 'terms', 'cookies', "insights/{$post->slug}"] as $path) {
            $this->assertContains('https://masakigreenrealty.co.tz/'.$path, $locs, $path);
        }
        $this->assertStringNotContainsString($draft->slug, $res->getContent());
        foreach (['admin', 'agent', 'account', 'compare', 'saved'] as $private) {
            $this->assertNotContains('https://masakigreenrealty.co.tz/'.$private, $locs);
        }
    }

    public function test_robots_allows_search_engines_only_on_the_live_site(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /')->assertDontSee('Sitemap:');

        $this->app['env'] = 'production';
        $live = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->getContent();
        foreach (['Disallow: /admin', 'Disallow: /agent', 'Disallow: /api/', 'Disallow: /account', 'Sitemap: https://masakigreenrealty.co.tz/sitemap.xml'] as $line) {
            $this->assertStringContainsString($line, $live);
        }
        $this->assertDoesNotMatchRegularExpression('#^Disallow: /\s*$#m', $live);
    }

    public function test_the_admin_checklist_gives_advice_and_a_score_but_never_blocks(): void
    {
        $weak = $this->listing(['title' => 'Flat', 'publication' => 'draft']);
        $check = SeoCheck::property($weak);
        $this->assertLessThan(50, $check['score']);
        $this->assertFalse(collect($check['checks'])->firstWhere('label', 'Photos')['ok']);

        $good = $this->listing(['title' => 'Three bedroom family villa with garden in Masaki',
            'short' => 'A bright three bedroom villa with a large garden, a pool and parking, a short walk from the Masaki beach.',
            'description' => str_repeat('Spacious rooms with lots of light, a modern kitchen and a quiet garden. ', 6)]);
        $this->photos($good, 5);
        $this->assertSame(100, SeoCheck::property($good->fresh())['score']);

        $post = $this->article('Short');
        $this->assertLessThan(100, SeoCheck::article($post)['score']);

        // shown on the admin forms, and publishing still works with a low score
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin', 'status' => 'active'])->save();
        $this->actingAs($admin)->get(route('admin.listings.edit', $weak))->assertOk()->assertSee('Search engine checklist')->assertSee('Advice only');
        $this->actingAs($admin)->get(route('admin.insights.edit', $post))->assertOk()->assertSee('Search engine checklist');
        $this->actingAs($admin)->post(route('admin.listings.approve', $weak))->assertRedirect();
        $this->assertSame('published', $weak->fresh()->publication);
    }
}
