<?php

namespace Tests\Feature;

use App\Http\Controllers\SpaController;
use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Access to every staff page, browser protection headers, upload folder rules (B18, DEC-120). */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        if (SpaController::$base && str_contains(SpaController::$base, 'mgr-spa-b18-')) {
            File::deleteDirectory(SpaController::$base);
        }
        SpaController::$base = null;
        parent::tearDown();
    }

    private const OPEN = ['admin/login', 'admin/forgot-password', 'agent/login', 'agent/forgot-password'];

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'status' => 'active'])->save();

        return $u;
    }

    /** @return list<array{0:string,1:string,2:\Illuminate\Routing\Route}> method, address with ids filled in, route */
    private function staffRoutes(): array
    {
        $out = [];
        foreach (Route::getRoutes()->getRoutes() as $r) {
            if (! preg_match('#^(admin|agent)(/|$)#', $r->uri()) || in_array($r->uri(), self::OPEN, true)) {
                continue;
            }
            foreach (array_diff($r->methods(), ['HEAD']) as $m) {
                // fill each {part} with a value its pattern accepts, so the address really reaches the page
                $uri = preg_replace_callback('/\{([^}?]+)\??\}/', function ($p) use ($r) {
                    $pattern = $r->wheres[$p[1]] ?? null;
                    $first = $pattern ? explode('|', $pattern)[0] : '1'; // e.g. "categories|amenities" → categories
                    foreach (['1', '00000000-0000-4000-8000-000000000001', $first, 'abc'] as $try) {
                        if (! $pattern || preg_match('#^(?:'.$pattern.')$#', $try)) {
                            return $try;
                        }
                    }

                    return '1';
                }, $r->uri());
                $out[] = [$m, '/'.$uri, $r];
            }
        }

        return $out;
    }

    public function test_every_staff_page_needs_sign_in_and_the_right_role(): void
    {
        $routes = $this->staffRoutes();
        $this->assertGreaterThan(80, count($routes));
        foreach ($routes as [$method, $uri, $route]) {
            $mw = $route->gatherMiddleware();
            $this->assertContains('auth', $mw, "$method $uri has no sign-in check");
            $role = collect($mw)->first(fn ($m) => str_starts_with($m, 'role:'));
            $this->assertNotNull($role, "$method $uri has no role check");
            $roles = explode(',', substr($role, 5));
            $this->assertSame(str_starts_with($uri, '/admin') ? ['super_admin', 'admin'] : ['agent'], $roles, "$method $uri has the wrong roles");
        }
    }

    public function test_guests_are_sent_to_sign_in_from_every_staff_page(): void
    {
        foreach ($this->staffRoutes() as [$method, $uri]) {
            $res = $this->call($method, $uri);
            $this->assertSame(302, $res->getStatusCode(), "$method $uri");
            $this->assertStringEndsWith(str_starts_with($uri, '/admin') ? '/admin/login' : '/agent/login', $res->headers->get('Location'), "$method $uri");
        }
    }

    public function test_other_roles_are_refused_on_every_staff_page(): void
    {
        $who = ['client' => $this->user('client'), 'agent' => $this->user('agent'), 'admin' => $this->user('admin')];
        foreach ($this->staffRoutes() as [$method, $uri]) {
            $refused = str_starts_with($uri, '/admin') ? ['client', 'agent'] : ['client', 'admin'];
            foreach ($refused as $role) {
                $status = $this->actingAs($who[$role])->call($method, $uri)->getStatusCode();
                $this->assertSame(403, $status, "$role on $method $uri");
            }
        }
    }

    public function test_super_admin_only_pages_refuse_admins(): void
    {
        $admin = $this->user('admin');
        foreach (['/admin/users', '/admin/activity', '/admin/personal-data', '/admin/settings', '/admin/email', '/admin/legal'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertForbidden();
        }
        $this->actingAs($admin)->post('/admin/personal-data/find', ['q' => 'someone@example.test'])->assertForbidden();
        $this->actingAs($admin)->post('/admin/personal-data/delete', ['q' => 'someone@example.test', 'confirm' => 'DELETE'])->assertForbidden();
    }

    public function test_pages_carry_the_protection_headers_and_a_matching_script_nonce(): void
    {
        // the website's page as built by the release (not built in the Laravel-only test run)
        SpaController::$base = sys_get_temp_dir().'/mgr-spa-b18-'.bin2hex(random_bytes(4));
        mkdir(SpaController::$base.'/pages', 0755, true);
        file_put_contents(SpaController::shellPath(), file_get_contents(base_path('../index.html')));

        $res = $this->get('/')->assertOk();
        $res->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=()', $res->headers->get('Permissions-Policy'));
        $csp = $res->headers->get('Content-Security-Policy');
        foreach (["default-src 'self'", "frame-ancestors 'self'", "object-src 'none'", "base-uri 'self'", "form-action 'self'"] as $part) {
            $this->assertStringContainsString($part, $csp);
        }
        $this->assertStringNotContainsString("'unsafe-inline' 'nonce", $csp);
        $this->assertDoesNotMatchRegularExpression("/script-src[^;]*'unsafe-(inline|eval)'/", $csp);
        preg_match("/'nonce-([^']+)'/", $csp, $m);
        $this->assertStringContainsString('<script nonce="'.$m[1].'">window.__MGR_DATA__=', $res->getContent());
        // a new nonce on every page
        $this->assertNotSame($csp, $this->get('/')->headers->get('Content-Security-Policy'));

        // staff pages: no inline scripts, only the script file
        $html = $this->actingAs($this->user('admin'))->get('/admin')->assertOk()->assertHeader('Content-Security-Policy')->getContent();
        $this->assertDoesNotMatchRegularExpression('#<script(?![^>]*\bsrc=)[^>]*>#', $html);
        $this->assertDoesNotMatchRegularExpression('/\son(submit|click|change|input|load)=/', $html);
    }

    public function test_api_answers_and_files_get_the_simple_headers_without_a_page_policy(): void
    {
        $api = $this->getJson('/api/settings')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertNull($api->headers->get('Content-Security-Policy'));
    }

    public function test_https_is_enforced_only_on_the_live_site(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
        $this->app['env'] = 'production';
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_nothing_in_the_uploads_folder_can_run(): void
    {
        $rules = file_get_contents(public_path('uploads/.htaccess'));
        foreach (['php_flag engine off', 'Require all denied', 'RemoveHandler .php', '-ExecCGI', 'nosniff', 'sandbox'] as $rule) {
            $this->assertStringContainsString($rule, $rules);
        }
        $this->assertMatchesRegularExpression('/FilesMatch "\(\?i\)\\\\\.\(php.*phtml.*phar.*svg.*js\)\$"/', $rules);
    }

    public function test_staff_page_scripts_live_in_one_file(): void
    {
        $js = file_get_contents(public_path('js/staff.js'));
        $this->assertStringContainsString('data-confirm', $js);
        $this->assertStringContainsString('data-autosubmit', $js);
        $this->assertStringContainsString('listing-form', $js);
    }
}
