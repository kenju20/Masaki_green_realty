<?php

namespace Tests\Feature;

use App\Http\Controllers\SpaController;
use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;
use App\Support\Translator;
use Database\Seeders\AmenitySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/** Multilingual groundwork (B9; DEC-040, DEC-042, DEC-063, DEC-107). */
class MultilingualTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-google-key-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, AmenitySeeder::class, PriceDisplayOptionSeeder::class]);
        SpaController::$base = sys_get_temp_dir().'/mgr-spa-b9-'.bin2hex(random_bytes(4));
        mkdir(SpaController::$base.'/pages', 0755, true);
        file_put_contents(SpaController::shellPath(), '<!doctype html><title>shell</title>');
        file_put_contents(SpaController::$base.'/pages/properties.html', '<!doctype html><title>English prerendered</title>');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(SpaController::$base);
        SpaController::$base = null;
        parent::tearDown();
    }

    private function swahiliOn(bool $withKey = true): void
    {
        config(['languages.active' => ['en', 'sw'], 'languages.google_key' => $withKey ? self::KEY : null]);
    }

    /** Pretend Google: prefixes each text with "SW:". */
    private function fakeGoogle(): void
    {
        Http::fake(['translation.googleapis.com/*' => fn (HttpRequest $r) => Http::response([
            'data' => ['translations' => array_map(fn ($q) => ['translatedText' => 'SW: '.$q], $r->data()['q'])],
        ])]);
    }

    private function listing(): Property
    {
        $p = Property::createWith([
            'category_id' => Category::where('slug', 'residential')->value('id'),
            'location_id' => Location::where('area', 'Masaki')->value('id'),
            'transaction' => 'sale', 'price' => 1000, 'currency' => 'USD',
            'price_display_option_id' => PriceDisplayOption::where('code', 'fixed')->value('id'),
            'bedrooms' => 3, 'bathrooms' => 2, 'availability' => 'available',
        ], ['title' => 'Sea View House', 'short_description' => 'Close to the beach', 'description' => 'A lovely home.', 'highlights' => ['Pool', 'Garden']],
            [], null, User::factory()->create(), 'published');
        $p->forceFill(['published_at' => now()])->save();

        return $p;
    }

    public function test_english_only_by_default_and_nothing_is_translated(): void
    {
        Http::fake();
        $this->getJson('/api/languages')->assertOk()->assertExactJson([
            'default' => 'en', 'show_switcher' => false,
            'languages' => [['code' => 'en', 'name' => 'English', 'native' => 'English', 'prefix' => '']],
        ]);
        config(['languages.google_key' => self::KEY]); // a key alone doesn't switch anything on
        $p = $this->listing();
        $this->app->terminate();
        Http::assertNothingSent();
        $this->assertSame(['en'], $p->translations()->pluck('locale')->all());
        $this->getJson("/api/properties/{$p->slug}?lang=sw")->assertOk()
            ->assertHeader('Content-Language', 'en')->assertJsonPath('property.title', 'Sea View House')->assertJsonPath('property.locale', 'en');
        $this->artisan('translations:fill')->expectsOutputToContain('Machine translation is off')->assertSuccessful();
    }

    public function test_switcher_data_with_a_second_language(): void
    {
        $this->swahiliOn();
        $this->getJson('/api/languages')->assertJsonPath('show_switcher', true)
            ->assertJsonPath('languages.1', ['code' => 'sw', 'name' => 'Swahili', 'native' => 'Kiswahili', 'prefix' => '/sw']);
    }

    public function test_saved_listing_is_machine_translated_after_the_page(): void
    {
        $this->swahiliOn();
        $this->fakeGoogle();
        $p = $this->listing();
        $this->assertSame(['en'], $p->translations()->pluck('locale')->all()); // not during the request
        $this->app->terminate();

        $sw = $p->translations()->where('locale', 'sw')->sole();
        $this->assertTrue($sw->is_machine_translated);
        $this->assertSame('SW: Sea View House', $sw->title);
        $this->assertSame('SW: A lovely home.', $sw->description);
        $this->assertSame(['SW: Pool', 'SW: Garden'], $sw->highlights);
        Http::assertSent(fn (HttpRequest $r) => $r->hasHeader('X-Goog-Api-Key', self::KEY)
            && ! str_contains($r->url(), self::KEY) && $r['target'] === 'sw' && $r['source'] === 'en');

        // API in Swahili, with English for anything else
        $this->getJson("/api/properties/{$p->slug}?lang=sw")->assertHeader('Content-Language', 'sw')
            ->assertJsonPath('property.title', 'SW: Sea View House')->assertJsonPath('property.locale', 'sw')
            ->assertJsonPath('property.machine_translated', true);
        $this->getJson('/api/properties?lang=sw')->assertJsonPath('data.0.title', 'SW: Sea View House');
        $this->getJson("/api/properties/{$p->slug}")->assertJsonPath('property.title', 'Sea View House');
        $this->getJson("/api/properties/{$p->slug}?lang=fr")->assertHeader('Content-Language', 'en'); // not switched on
    }

    public function test_english_change_refreshes_machine_text_but_keeps_text_a_person_wrote(): void
    {
        $this->swahiliOn();
        $this->fakeGoogle();
        $p = $this->listing();
        $this->app->terminate();
        $p->translations()->where('locale', 'en')->sole()->update(['title' => 'Sea View Villa']);
        $this->assertSame(0, $p->translations()->where('locale', 'sw')->count()); // English shown meanwhile
        $this->getJson("/api/properties/{$p->slug}?lang=sw")->assertJsonPath('property.title', 'Sea View Villa');
        $this->app->terminate();
        $this->assertSame('SW: Sea View Villa', $p->translations()->where('locale', 'sw')->value('title'));

        $p->translations()->where('locale', 'sw')->update(['title' => 'Nyumba ya Bahari', 'is_machine_translated' => false]);
        $p->translations()->where('locale', 'en')->sole()->update(['title' => 'Sea View Home']);
        $this->app->terminate();
        $this->assertSame('Nyumba ya Bahari', $p->translations()->where('locale', 'sw')->value('title'));
    }

    public function test_google_failure_shows_english_and_the_schedule_fills_it_later(): void
    {
        $this->swahiliOn();
        $googleDown = true;
        Http::fake(['translation.googleapis.com/*' => function (HttpRequest $r) use (&$googleDown) {
            return $googleDown
                ? Http::response(['error' => ['message' => 'Backend unavailable']], 503)
                : Http::response(['data' => ['translations' => array_map(fn ($q) => ['translatedText' => 'SW: '.$q], $r->data()['q'])]]);
        }]);
        $p = $this->listing();
        $this->app->terminate();
        $this->assertSame(0, $p->translations()->where('locale', 'sw')->count());
        $this->getJson("/api/properties/{$p->slug}?lang=sw")->assertOk()->assertJsonPath('property.title', 'Sea View House');

        $googleDown = false;
        $this->artisan('translations:fill')->expectsOutput('Made 1 translation(s).')->assertSuccessful();
        $this->assertSame('SW: Sea View House', $p->translations()->where('locale', 'sw')->value('title'));
        $this->artisan('translations:fill')->expectsOutput('Made 0 translation(s).');
    }

    public function test_errors_never_contain_the_key(): void
    {
        $this->swahiliOn();
        Http::fake(['translation.googleapis.com/*' => Http::response(['error' => ['message' => 'API key '.self::KEY.' not valid']], 400)]);
        try {
            Translator::translate(['Hello'], 'sw');
            $this->fail('expected an exception');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('HTTP 400', $e->getMessage());
            $this->assertStringNotContainsString(self::KEY, $e->getMessage());
        }
        config(['languages.google_key' => null]);
        $this->assertFalse(Translator::enabled());
    }

    public function test_language_prefix_addresses(): void
    {
        $this->get('/sw/properties')->assertNotFound(); // Swahili not switched on
        $this->get('/properties')->assertOk()->assertSee('English prerendered')->assertHeader('Content-Language', 'en');

        $this->swahiliOn(withKey: false);
        $this->get('/sw/properties')->assertOk()->assertSee('shell')->assertHeader('Content-Language', 'sw');
        $this->get('/sw')->assertOk()->assertHeader('Content-Language', 'sw');
        $this->get('/sw/not-a-page')->assertNotFound();
        $this->get('/fr/properties')->assertNotFound();
        $this->get('/properties')->assertOk()->assertSee('English prerendered'); // English addresses unchanged
        $this->get('/sw/admin')->assertNotFound();
    }
}
