<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/** One plain-words error shape for the API, and API notes that match the routes (B17, DEC-119). */
class ApiErrorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // addresses that fail on purpose, to check what visitors would see
        Route::middleware('api')->prefix('api/test-errors')->group(function () {
            Route::get('crash', fn () => throw new RuntimeException('SQLSTATE[42S02]: secret table users_private in /home/x/app.php'));
            Route::get('csrf', fn () => throw new TokenMismatchException('CSRF token mismatch.'));
            Route::get('maintenance', fn () => abort(503));
            Route::get('too-large', fn () => throw new PostTooLargeException);
            Route::get('forbidden', fn () => abort(403));
        });
        RateLimiter::clear('enquiries');
    }

    private function assertPlain($res, int $status, string $message): void
    {
        $res->assertStatus($status)->assertExactJson(['message' => $message]);
    }

    public function test_common_errors_have_one_plain_shape(): void
    {
        $this->assertPlain($this->getJson('/api/does-not-exist'), 404, "This address doesn't exist.");
        $this->assertPlain($this->deleteJson('/api/faq'), 405, "This address doesn't accept that kind of request.");
        $this->assertPlain($this->getJson('/api/auth/me'), 401, 'Please sign in to continue.');
        $this->assertPlain($this->getJson('/api/test-errors/forbidden'), 403, "You don't have permission to do that.");
        $this->assertPlain($this->getJson('/api/test-errors/csrf'), 419, 'Your session has expired. Refresh the page and try again.');
        $this->assertPlain($this->getJson('/api/test-errors/too-large'), 413, 'The file is too large.');
        $this->assertPlain($this->getJson('/api/test-errors/maintenance'), 503, 'The website is being updated. Please try again in a few minutes.');
        // without asking for JSON too: API answers are always JSON
        $this->get('/api/does-not-exist')->assertNotFound()->assertHeader('Content-Type', 'application/json');
    }

    public function test_a_signed_in_staff_member_on_a_client_address_is_refused_plainly(): void
    {
        $agent = User::factory()->create();
        $agent->forceFill(['role' => 'agent', 'status' => 'active'])->save();
        $this->assertPlain($this->actingAs($agent)->getJson('/api/auth/me'), 403, "You don't have permission to do that.");
    }

    public function test_messages_given_by_our_own_code_are_kept(): void
    {
        $this->assertPlain($this->getJson('/api/insights/no-such-article'), 404, 'Article not found.');
        $this->assertPlain($this->getJson('/api/properties/no-such-listing'), 404, 'This property is not available.');
        $this->getJson('/api/properties/compare')->assertStatus(422)->assertJsonPath('message', 'Give up to 4 references, e.g. ?refs=MGR-0001,MGR-0002');
    }

    public function test_unexpected_errors_never_show_internal_details_even_in_debug_mode(): void
    {
        foreach ([false, true] as $debug) {
            config(['app.debug' => $debug]);
            $res = $this->getJson('/api/test-errors/crash');
            $this->assertPlain($res, 500, 'Something went wrong on our side. Please try again in a moment.');
            $this->assertStringNotContainsString('SQLSTATE', $res->getContent());
            $this->assertStringNotContainsString('/home/', $res->getContent());
        }
    }

    public function test_form_checks_keep_a_message_per_field(): void
    {
        $res = $this->postJson('/api/enquiries', [])->assertStatus(422);
        $res->assertJsonStructure(['message', 'errors' => ['name', 'message', 'consent']]);
        $this->assertSame($res->json('errors.name.0'), 'The name field is required.');
    }

    public function test_too_many_requests_says_how_long_to_wait(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/enquiries', []);
        }
        $res = $this->postJson('/api/enquiries', [])->assertStatus(429)->assertHeader('Retry-After');
        $this->assertSame('Too many requests. Please wait a moment and try again.', $res->json('message'));
        $this->assertGreaterThan(0, $res->json('retry_after'));
        $this->assertSame(['message', 'retry_after'], array_keys($res->json()));
    }

    public function test_messages_fall_back_to_english_for_other_languages(): void
    {
        config(['languages.active' => ['en', 'sw']]);
        $this->assertPlain($this->getJson('/api/insights/no-such-article?lang=sw'), 404, 'Article not found.');
        $this->assertPlain($this->getJson('/api/auth/me?lang=sw'), 401, 'Please sign in to continue.');
    }

    public function test_web_pages_keep_their_own_error_pages(): void
    {
        $this->get('/property/no-such-listing/brochure.pdf')->assertNotFound()->assertDontSee('"message"', false);
    }

    public function test_the_api_notes_list_every_api_address_and_nothing_else(): void
    {
        $notes = file_get_contents(base_path('../plan/docs/API.md'));
        preg_match_all('/^\| `(GET|POST|PUT|PATCH|DELETE)` \| `\/(api\/[^`]+)` \|/m', $notes, $m, PREG_SET_ORDER);
        $documented = collect($m)->map(fn ($x) => $x[1].' '.$x[2])->sort()->values()->all();

        $routes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => str_starts_with($r->uri(), 'api/') && ! str_starts_with($r->uri(), 'api/test-errors'))
            ->flatMap(fn ($r) => collect($r->methods())->reject(fn ($v) => $v === 'HEAD')->map(fn ($v) => $v.' '.$r->uri()))
            ->sort()->values()->all();

        $this->assertSame($routes, $documented, 'plan/docs/API.md must list exactly the addresses in routes/api.php.');
    }
}
