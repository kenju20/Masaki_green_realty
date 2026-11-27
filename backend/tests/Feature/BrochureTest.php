<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Amenity;
use App\Models\Category;
use App\Models\ExchangeRate;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use App\Support\Brochure;
use App\Support\ExchangeRates;
use Database\Seeders\AmenitySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Property PDF brochures (B16, DEC-010, DEC-118). */
class BrochureTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        config(['app.url' => 'https://masakigreenrealty.co.tz']);
        $this->seed([CategorySeeder::class, LocationSeeder::class, PriceDisplayOptionSeeder::class, AmenitySeeder::class]);
        File::deleteDirectory(Brochure::dir());
        ExchangeRates::forget();
        RateLimiter::clear('brochure');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(Brochure::dir());
        ExchangeRates::forget();
        parent::tearDown();
    }

    private function listing(array $o = []): Property
    {
        $o += ['title' => 'Family house '.(++$this->n), 'tx' => 'sale', 'price' => 450000, 'cur' => 'USD', 'opt' => 'fixed', 'availability' => 'available',
            'publication' => 'published', 'agent' => null, 'description' => "Bright rooms.\n\nLarge garden."];
        $p = Property::createWith([
            'category_id' => Category::where('slug', 'residential')->value('id'),
            'location_id' => Location::where('area', 'Masaki')->value('id'),
            'transaction' => $o['tx'], 'rent_term' => $o['tx'] === 'rent' ? 'month' : null,
            'price' => $o['price'], 'currency' => $o['cur'],
            'price_display_option_id' => PriceDisplayOption::where('code', $o['opt'])->value('id'),
            'bedrooms' => 4, 'bathrooms' => 3, 'size_m2' => 320, 'availability' => $o['availability'],
        ], ['title' => $o['title'], 'description' => $o['description'], 'highlights' => ['Sea view', 'Borehole']],
            Amenity::limit(2)->pluck('id')->all(), $o['agent'], $o['agent'] ?? User::factory()->create(), $o['publication']);
        $p->forceFill(['published_at' => $o['publication'] === 'draft' ? null : now()->subDay()])->save();

        return $p->fresh(Brochure::WITH);
    }

    private function agent(array $show = []): User
    {
        $a = User::factory()->create(['email' => 'amina@example.test']);
        $a->forceFill(['role' => 'agent', 'status' => 'active'])->save();
        $profile = new AgentProfile(['display_name' => 'Amina Juma', 'phone' => '+255 711 222 333', 'specialty' => 'Residential sales']);
        $profile->slug = AgentProfile::uniqueSlug('Amina Juma');
        $a->agentProfile()->save($profile);
        $a->agentDisplay()->create($show + ['show_name' => true, 'show_phone' => false, 'show_email' => false]);

        return $a;
    }

    private function rate(): void
    {
        ExchangeRate::forceCreate(['base' => 'USD', 'quote' => 'TZS', 'rate' => 2600, 'rate_date' => '2026-11-26', 'source' => 'bot', 'fetched_at' => now()]);
        ExchangeRates::forget();
    }

    public function test_a_public_listing_downloads_as_a_pdf_file(): void
    {
        $p = $this->listing();
        $res = $this->get("/property/{$p->slug}/brochure.pdf")->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Robots-Tag', 'noindex');
        $this->assertStringContainsString('attachment; filename='.$p->reference.'-brochure.pdf', $res->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', file_get_contents($res->getFile()->getPathname()));
    }

    public function test_the_brochure_shows_the_listing_with_both_currencies_and_the_rate(): void
    {
        $this->rate();
        $p = $this->listing(['title' => 'Villa with garden in Masaki']);
        $html = Brochure::html($p, 'en', false);

        foreach (['Villa with garden in Masaki', 'For Sale', 'Ref '.$p->reference, 'Masaki, Dar es Salaam', 'USD 450,000',
            '≈ TZS 1,170,000,000 (approx.)', 'Approximate, at the Bank of Tanzania rate of TZS 2,600.00 per USD on 26 Nov 2026. The listed price is the official one.',
            'Price terms', 'Fixed', '320 m²', 'Bright rooms.', 'Large garden.', 'Sea view', 'Borehole',
            'Listed by Masaki Green Realty', '+255 657 633 698', 'info@masakigreenrealty.co.tz', 'https://masakigreenrealty.co.tz/property/'.$p->slug] as $text) {
            $this->assertStringContainsString(e($text), $html, $text);
        }
        $this->assertStringNotContainsString('class="status', $html); // available: no label
    }

    public function test_rent_from_and_price_on_request_are_written_like_on_the_website(): void
    {
        $this->rate();
        $rent = Brochure::html($this->listing(['tx' => 'rent', 'price' => 2500]), 'en', false);
        $this->assertStringContainsString('USD 2,500 / month', $rent);
        $this->assertStringContainsString('For Rent', $rent);

        $from = Brochure::html($this->listing(['opt' => 'from', 'price' => 68524]), 'en', false);
        $this->assertStringContainsString('From USD 68,524', $from);
        $this->assertStringContainsString('≈ from TZS', $from);

        // the logo's embedded data is left out of the check: only the text matters
        $onRequest = preg_replace('#data:image/[a-z]+;base64,[A-Za-z0-9+/=]+#', '', Brochure::html($this->listing(['opt' => 'on_request', 'price' => 987654]), 'en', false));
        $this->assertStringContainsString('Price on request', $onRequest);
        $this->assertStringNotContainsString('987', $onRequest);
        $this->assertStringNotContainsString('≈', $onRequest);
        $this->assertStringNotContainsString('rate of TZS', $onRequest);
    }

    public function test_the_agent_line_shows_only_what_the_admin_allows(): void
    {
        $agent = $this->agent();
        $p = $this->listing(['agent' => $agent]);
        $html = Brochure::html($p, 'en', false);
        $this->assertStringContainsString('Your agent', $html);
        $this->assertStringContainsString('Amina Juma', $html);
        $this->assertStringNotContainsString('+255 711 222 333', $html);
        $this->assertStringNotContainsString('amina@example.test', $html);

        $agent->agentDisplay->update(['show_phone' => true, 'show_email' => true, 'show_name' => true]);
        $html = Brochure::html($p->fresh(Brochure::WITH), 'en', false);
        $this->assertStringContainsString('+255 711 222 333', $html);
        $this->assertStringContainsString('amina@example.test', $html);

        $agent->agentDisplay->update(['show_name' => false]);
        $this->assertStringNotContainsString('Amina Juma', Brochure::html($p->fresh(Brochure::WITH), 'en', false));
    }

    public function test_sold_rented_and_reserved_listings_get_a_label(): void
    {
        foreach (['sold' => 'Sold', 'rented' => 'Rented', 'reserved' => 'Reserved'] as $availability => $label) {
            $p = $this->listing(['availability' => $availability, 'tx' => $availability === 'rented' ? 'rent' : 'sale']);
            $this->get("/property/{$p->slug}/brochure.pdf")->assertOk();
            $this->assertStringContainsString('class="status '.strtolower($label).'">'.$label.'</div>', Brochure::html($p, 'en', false));
        }
    }

    public function test_drafts_are_not_found_and_removed_listings_are_gone(): void
    {
        $draft = $this->listing(['publication' => 'draft']);
        $this->get("/property/{$draft->slug}/brochure.pdf")->assertNotFound();
        $archived = $this->listing(['publication' => 'archived']);
        $this->get("/property/{$archived->slug}/brochure.pdf")->assertStatus(410);
        $deleted = $this->listing();
        $deleted->delete();
        $this->get("/property/{$deleted->slug}/brochure.pdf")->assertStatus(410);
        $this->get('/property/never-existed/brochure.pdf')->assertNotFound();
        $this->assertSame([], glob(Brochure::dir().'/*') ?: []);
    }

    public function test_photos_are_embedded_and_a_missing_photo_does_not_stop_the_brochure(): void
    {
        $p = $this->listing();
        $img = imagecreatetruecolor(1600, 1067);
        imagefill($img, 0, 0, imagecolorallocate($img, 30, 120, 40));
        ob_start();
        imagewebp($img);
        Storage::disk('uploads')->put("properties/{$p->id}/a-1600.webp", ob_get_clean());
        foreach (['a' => true, 'missing' => false] as $name => $cover) {
            $row = new PropertyImage(['alt' => 'Front']);
            $row->forceFill(['path' => "properties/{$p->id}/{$name}-1600.webp", 'width' => 1600, 'height' => 1067, 'is_cover' => $cover, 'sort_order' => $cover ? 0 : 1]);
            $p->images()->save($row);
        }
        $html = Brochure::html($p->fresh(Brochure::WITH), 'en');
        $this->assertSame(1, substr_count($html, 'data:image/jpeg;base64,'));
        $this->assertStringContainsString('data:image/png;base64,', $html); // the logo
        $this->get("/property/{$p->slug}/brochure.pdf")->assertOk();
    }

    public function test_the_saved_copy_is_reused_until_the_listing_changes(): void
    {
        $p = $this->listing();
        $first = $this->get("/property/{$p->slug}/brochure.pdf")->assertOk()->getFile()->getPathname();
        $again = $this->get("/property/{$p->slug}/brochure.pdf")->assertOk()->getFile()->getPathname();
        $this->assertSame($first, $again);
        $this->assertCount(1, glob(Brochure::dir().'/*.pdf'));

        $p->translations()->where('locale', 'en')->update(['title' => 'A new title']);
        $changed = $this->get("/property/{$p->slug}/brochure.pdf")->assertOk()->getFile()->getPathname();
        $this->assertNotSame($first, $changed);
        $this->assertFileDoesNotExist($first); // the old copy is removed
        $this->assertCount(1, glob(Brochure::dir().'/*.pdf'));

        // a new exchange rate also makes a new copy
        $this->rate();
        $this->assertNotSame($changed, $this->get("/property/{$p->slug}/brochure.pdf")->getFile()->getPathname());
    }

    public function test_the_brochure_follows_the_language_of_the_page(): void
    {
        config(['languages.active' => ['en', 'sw']]);
        $p = $this->listing(['title' => 'House in Masaki']);
        $p->translations()->create(['locale' => 'sw', 'title' => 'Nyumba Masaki', 'description' => 'Nyumba nzuri.', 'highlights' => []]);
        $p = $p->fresh(Brochure::WITH);
        $sw = Brochure::html($p, 'sw', false);
        $this->assertStringContainsString('Nyumba Masaki', $sw);
        $this->assertStringContainsString('https://masakigreenrealty.co.tz/sw/property/'.$p->slug, $sw);
        $this->get("/property/{$p->slug}/brochure.pdf?lang=sw")->assertOk();
        $this->get("/property/{$p->slug}/brochure.pdf?lang=xx")->assertOk(); // unknown: English
        $this->assertCount(2, glob(Brochure::dir().'/*.pdf'));
    }

    public function test_text_from_the_database_cannot_break_the_brochure(): void
    {
        $p = $this->listing(['title' => 'Villa <img src="http://evil.test/x.png"> & "garden"', 'description' => '<script>alert(1)</script>']);
        $html = Brochure::html($p, 'en', false);
        $this->assertStringNotContainsString('<img src="http://evil.test', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('Villa &lt;img', $html);
        $this->get("/property/{$p->slug}/brochure.pdf")->assertOk();
    }

    public function test_downloads_are_limited_per_visitor(): void
    {
        $p = $this->listing();
        for ($i = 0; $i < 20; $i++) {
            $this->get("/property/{$p->slug}/brochure.pdf")->assertOk();
        }
        $this->get("/property/{$p->slug}/brochure.pdf")->assertStatus(429);
    }

    public function test_old_saved_copies_are_cleaned_up(): void
    {
        File::ensureDirectoryExists(Brochure::dir());
        $old = Brochure::dir().'/1-en-old.pdf';
        $fresh = Brochure::dir().'/2-en-new.pdf';
        file_put_contents($old, 'x');
        file_put_contents($fresh, 'x');
        touch($old, now()->subDays(31)->getTimestamp());
        $this->artisan('brochures:clean')->assertSuccessful();
        $this->assertFileDoesNotExist($old);
        $this->assertFileExists($fresh);
    }
}
