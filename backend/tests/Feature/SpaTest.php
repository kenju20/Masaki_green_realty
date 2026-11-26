<?php

namespace Tests\Feature;

use App\Http\Controllers\SpaController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** F15: Laravel serves the React site at normal page addresses (DEC-047). */
class SpaTest extends TestCase
{
    use RefreshDatabase;

    private ?string $backup = null;

    protected function setUp(): void
    {
        parent::setUp();
        $shell = SpaController::shellPath();
        if (is_file($shell)) {
            $this->backup = file_get_contents($shell);
        }
        @mkdir(dirname($shell), 0755, true);
        file_put_contents($shell, '<!doctype html><title>Masaki SPA test shell</title><div id="root"></div>');
    }

    protected function tearDown(): void
    {
        $shell = SpaController::shellPath();
        $this->backup === null ? @unlink($shell) : file_put_contents($shell, $this->backup);
        parent::tearDown();
    }

    public static function pages(): array
    {
        return array_map(fn ($p) => [$p], [
            '/', '/properties', '/property/5-bedroom-house-mbezi-beach-mgr-0002', '/compare', '/saved',
            '/services', '/about', '/insights', '/insights/buying-property-in-tanzania', '/faq',
            '/contact', '/privacy', '/terms', '/cookies',
        ]);
    }

    #[DataProvider('pages')]
    public function test_every_public_page_address_serves_the_react_site(string $path): void
    {
        $this->get($path)
            ->assertOk()
            ->assertSee('Masaki SPA test shell', false)
            ->assertHeader('Content-Type', 'text/html; charset=UTF-8');
    }

    public function test_the_page_is_never_cached_so_new_releases_show_at_once(): void
    {
        $cache = $this->get('/about')->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cache);
        $this->assertStringContainsString('no-cache', $cache);
    }

    public function test_unknown_addresses_get_the_site_with_a_404_status(): void
    {
        foreach (['/no-such-page', '/property', '/property/a/b', '/insights/Bad_Slug', '/account'] as $path) {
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
}
