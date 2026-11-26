<?php

namespace Tests\Feature;

use App\Http\Controllers\SpaController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** F15: Laravel serves the React site at normal page addresses (DEC-047). */
class SpaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // A temporary built site, so tests never depend on (or touch) a local build
        SpaController::$base = sys_get_temp_dir().'/mgr-spa-test-'.bin2hex(random_bytes(4));
        mkdir(SpaController::$base, 0755, true);
        file_put_contents(SpaController::shellPath(), '<!doctype html><title>Masaki SPA test shell</title><div id="root"></div>');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(SpaController::$base);
        SpaController::$base = null;
        parent::tearDown();
    }

    public static function pages(): array
    {
        return array_map(fn ($p) => [$p], [
            '/', '/properties', '/compare', '/saved',
            '/services', '/about', '/insights', '/faq',
            '/contact', '/privacy', '/terms', '/cookies',
            '/account', '/account/login', '/account/register', '/account/forgot-password', '/account/reset-password',
            '/become-an-agent', '/become-an-agent/update/12', '/newsletter/confirmed', '/newsletter/unsubscribe',
        ]);
    }

    #[DataProvider('pages')]
    public function test_every_public_page_address_serves_the_react_site(string $path): void
    {
        // database pages (Insights, FAQ, legal) get their own title and readable content (B14)
        $this->get($path)
            ->assertOk()
            ->assertSee('<div id="root"', false)
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    public function test_an_unknown_listing_gets_the_site_with_a_404_status(): void
    {
        // listings that exist get their page and SEO (tested in SeoTest, B14)
        $this->get('/property/5-bedroom-house-mbezi-beach-mgr-0002')->assertNotFound()->assertSee('Masaki SPA test shell', false);
    }

    public function test_the_page_is_never_cached_so_new_releases_show_at_once(): void
    {
        $cache = $this->get('/about')->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cache);
        $this->assertStringContainsString('no-cache', $cache);
    }

    public function test_unknown_addresses_get_the_site_with_a_404_status(): void
    {
        foreach (['/no-such-page', '/property', '/property/a/b', '/insights/Bad_Slug', '/account/other'] as $path) {
            $this->get($path)->assertNotFound()->assertSee('Masaki SPA test shell', false);
        }
    }

    public function test_staff_api_and_health_addresses_are_not_the_react_site(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Admin sign in')->assertDontSee('Masaki SPA test shell', false);
        $this->get('/agent/login')->assertOk()->assertSee('Agent sign in');
        $this->get('/up')->assertOk();
        $this->getJson('/api/auth/me')->assertUnauthorized();

        $this->get('/admin/no-such-page')->assertNotFound()->assertDontSee('Masaki SPA test shell', false);
        $this->get('/agent/no-such-page')->assertNotFound()->assertDontSee('Masaki SPA test shell', false);
        $this->getJson('/api/no-such-endpoint')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_a_missing_build_gives_a_clear_error_instead_of_a_blank_page(): void
    {
        unlink(SpaController::shellPath());
        $this->get('/about')->assertStatus(503);
    }

    private function prerender(string $path, string $html): void
    {
        $file = SpaController::prerenderedPath($path);
        @mkdir(dirname($file), 0755, true);
        file_put_contents($file, $html);
    }

    public function test_a_pre_rendered_page_is_served_when_it_exists(): void
    {
        $this->prerender('', '<h1>Prerendered home</h1>');
        $this->prerender('about', '<h1>Prerendered about</h1>');
        $this->prerender('services', '<h1>Prerendered services</h1>');

        $this->get('/')->assertOk()->assertSee('Prerendered home', false);
        $this->get('/about')->assertOk()->assertSee('Prerendered about', false)->assertDontSee('Masaki SPA test shell', false);
        $this->get('/services')->assertOk()->assertSee('Prerendered services', false);
        $this->assertStringContainsString('no-store', $this->get('/about')->headers->get('Cache-Control'));
    }

    public function test_addresses_with_filters_get_the_shell_so_results_are_right(): void
    {
        $this->prerender('properties', '<h1>Prerendered properties</h1>');
        $this->get('/properties')->assertSee('Prerendered properties', false);
        $this->get('/properties?tx=rent')->assertOk()->assertSee('Masaki SPA test shell', false)->assertDontSee('Prerendered properties', false);
    }

    public function test_pages_without_a_pre_rendered_file_fall_back_to_the_shell(): void
    {
        $file = SpaController::prerenderedPath('contact');
        $this->assertFileDoesNotExist($file);
        $this->get('/contact')->assertOk()->assertSee('Masaki SPA test shell', false);
    }

    public function test_unknown_addresses_never_use_a_pre_rendered_file(): void
    {
        $this->prerender('about', '<h1>Prerendered about</h1>');
        $this->get('/about/extra')->assertNotFound()->assertSee('Masaki SPA test shell', false);
        $this->get('/../about')->assertNotFound();
    }
}
