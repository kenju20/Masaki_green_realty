<?php

namespace Tests\Feature;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Notifications\NewsletterConfirm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Newsletter: double opt-in, consent, unsubscribe, Super admin list (F24; DEC-052, DEC-109). */
class NewsletterTest extends TestCase
{
    use RefreshDatabase;

    private const OK = 'Thank you. Please check your inbox and click the link to confirm your subscription.';

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function signUp(array $over = [])
    {
        return $this->postJson('/api/newsletter', array_merge(['email' => 'Neema@Example.test', 'consent' => true, 'source' => 'home'], $over));
    }

    private function confirmLink(string $to = 'neema@example.test'): string
    {
        $link = null;
        Notification::assertSentOnDemand(NewsletterConfirm::class, function ($n, $c, $notifiable) use ($to, &$link) {
            if ($notifiable->routes['mail'] !== $to) {
                return false;
            }
            $link = $n->toMail(new AnonymousNotifiable)->actionUrl;

            return true;
        });

        return $link;
    }

    private function superAdmin(string $role = 'super_admin'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'status' => 'active'])->save();

        return $u;
    }

    public function test_sign_up_waits_for_confirmation_then_counts(): void
    {
        $this->signUp()->assertCreated()->assertJsonPath('message', self::OK);
        $s = NewsletterSubscriber::sole();
        $this->assertSame(['neema@example.test', 'home', 'waiting'], [$s->email, $s->source, $s->status()]);
        $this->assertNotNull($s->consent_at);
        $this->assertSame(48, strlen($s->unsubscribe_token));
        $this->assertSame(0, NewsletterSubscriber::active()->count());

        $link = $this->confirmLink();
        $this->get($link)->assertRedirect(config('app.url').'/newsletter/confirmed');
        $this->assertSame('active', $s->fresh()->status());
        $this->get($link)->assertRedirect(config('app.url').'/newsletter/confirmed'); // clicking twice is fine
    }

    public function test_consent_and_email_are_required_and_spam_is_ignored(): void
    {
        $this->signUp(['consent' => false])->assertJsonValidationErrors('consent');
        $this->signUp(['email' => 'not-an-email'])->assertJsonValidationErrors('email');
        $this->signUp(['source' => 'elsewhere'])->assertJsonValidationErrors('source');
        $this->signUp(['website' => 'http://spam'])->assertCreated()->assertJsonPath('message', self::OK);
        $this->assertSame(0, NewsletterSubscriber::count());
        Notification::assertNothingSent();
    }

    public function test_same_answer_for_people_already_on_the_list_and_no_repeat_emails(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->signUp()->assertCreated();
        $this->signUp(['source' => 'footer'])->assertCreated()->assertJsonPath('message', self::OK);
        Notification::assertSentOnDemandTimes(NewsletterConfirm::class, 1); // within 10 minutes: no second email
        $this->travel(11)->minutes();
        $this->signUp()->assertCreated();
        Notification::assertSentOnDemandTimes(NewsletterConfirm::class, 2);

        $this->get($this->confirmLink());
        $this->signUp()->assertCreated()->assertJsonPath('message', self::OK); // already subscribed
        Notification::assertSentOnDemandTimes(NewsletterConfirm::class, 2);
        $this->assertSame(1, NewsletterSubscriber::count());
    }

    public function test_bad_or_expired_confirmation_links(): void
    {
        $this->signUp();
        $link = $this->confirmLink();
        $this->get($link.'x')->assertRedirect(config('app.url').'/newsletter/confirmed?link=invalid');
        $this->travel(8)->days();
        $this->get($link)->assertRedirect(config('app.url').'/newsletter/confirmed?link=invalid');
        $this->assertSame('waiting', NewsletterSubscriber::sole()->status());
    }

    public function test_unsubscribe_and_sign_up_again(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->signUp();
        $this->get($this->confirmLink());
        $s = NewsletterSubscriber::sole();

        $this->postJson('/api/newsletter/unsubscribe', ['token' => $s->unsubscribe_token])->assertOk()->assertJsonPath('message', "You have been unsubscribed. You won't receive our newsletter any more.");
        $this->assertSame('unsubscribed', $s->fresh()->status());
        $this->postJson('/api/newsletter/unsubscribe', ['token' => $s->unsubscribe_token])->assertOk(); // twice is fine
        $this->postJson('/api/newsletter/unsubscribe', ['token' => str_repeat('x', 48)])->assertNotFound();
        $this->postJson('/api/newsletter/unsubscribe', ['token' => 'short'])->assertUnprocessable();
        // an old confirmation link can't bring them back
        $this->get($this->confirmLink())->assertRedirect(config('app.url').'/newsletter/confirmed?link=invalid');
        $this->assertSame('unsubscribed', $s->fresh()->status());

        $this->travel(11)->minutes();
        $this->signUp()->assertCreated();
        $this->assertSame('waiting', $s->fresh()->status());
        Notification::assertSentOnDemandTimes(NewsletterConfirm::class, 2);
        $this->assertSame(1, DB::table('activity_log')->where('action', 'newsletter.unsubscribed')->count());
    }

    public function test_confirmation_email_has_the_unsubscribe_link(): void
    {
        $this->signUp();
        $s = NewsletterSubscriber::sole();
        Notification::assertSentOnDemand(NewsletterConfirm::class, function ($n) use ($s) {
            $html = (string) $n->toMail(new AnonymousNotifiable)->render();

            return str_contains($html, '/newsletter/unsubscribe?token='.$s->unsubscribe_token) && str_contains($html, 'Confirm my subscription');
        });
    }

    public function test_five_sign_ups_per_ten_minutes(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->signUp(['email' => "p{$i}@example.test"])->assertCreated();
        }
        $this->signUp(['email' => 'p6@example.test'])->assertStatus(429);
    }

    public function test_only_the_super_admin_sees_and_downloads_the_list(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        foreach (['a@example.test', 'b@example.test', '=cmd@example.test'] as $e) {
            $this->signUp(['email' => $e]);
        }
        foreach (['a@example.test', '=cmd@example.test'] as $e) {
            $this->get($this->confirmLink($e));
        }
        NewsletterSubscriber::where('email', 'b@example.test')->first(); // stays waiting

        $super = $this->superAdmin();
        $this->actingAs($super)->get('/admin/newsletter')->assertOk()->assertSee('a@example.test')->assertSee('b@example.test')->assertSee('Waiting for confirmation');
        $this->get('/admin/newsletter?status=active')->assertSee('a@example.test')->assertDontSee('b@example.test');
        $csv = $this->get('/admin/newsletter/export')->assertOk()->streamedContent();
        $this->assertStringContainsString('Email,Confirmed,"Signed up from","Unsubscribe link"', $csv);
        $this->assertStringContainsString('a@example.test', $csv);
        $this->assertStringNotContainsString('b@example.test', $csv); // only confirmed people
        $this->assertStringContainsString("'=cmd@example.test", $csv); // formula escaped
        $this->assertStringContainsString('/newsletter/unsubscribe?token=', $csv);

        $this->flushSession();
        foreach (['admin', 'agent', 'client'] as $role) {
            $this->actingAs($this->superAdmin($role))->get('/admin/newsletter')->assertForbidden();
            $this->get('/admin/newsletter/export')->assertForbidden();
            $this->flushSession();
        }
    }
}
