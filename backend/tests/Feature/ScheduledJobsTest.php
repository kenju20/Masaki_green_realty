<?php

namespace Tests\Feature;

use App\Console\Commands\FetchExchangeRate;
use App\Models\AgentApplication;
use App\Models\User;
use App\Notifications\NewLead;
use App\Notifications\TestEmail;
use App\Support\CronStatus;
use App\Support\FailedEmails;
use App\Support\Mailer;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Scheduled jobs and their fallbacks (B12; DEC-088, DEC-106). */
class ScheduledJobsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        Cache::flush();
    }

    private function user(string $role): User
    {
        $u = User::factory()->create(['password' => 'correct-horse-1']);
        $u->forceFill(['role' => $role, 'status' => 'active'])->save();

        return $u;
    }

    private function application(string $status, ?int $daysAgo, bool $photo = false): AgentApplication
    {
        $a = new AgentApplication(['name' => "App {$status}", 'email' => uniqid().'@example.test', 'phone' => '+255 700 000 000']);
        $path = null;
        if ($photo) {
            $base = 'agents/applications/'.uniqid();
            Storage::disk('uploads')->put("{$base}-400.webp", 'x');
            Storage::disk('uploads')->put("{$base}-800.webp", 'x');
            $path = "{$base}-800.webp";
        }
        $a->forceFill(['status' => $status, 'agreed_terms_at' => now()->subDays(60), 'photo_path' => $path,
            'reviewed_at' => $daysAgo === null ? null : now()->subDays($daysAgo)])->save();

        return $a;
    }

    /** Messages captured by the "array" mail transport used in tests. */
    private function sentEmails(): array
    {
        return array_map(fn ($m) => $m->getOriginalMessage(), iterator_to_array(app('mailer')->getSymfonyTransport()->messages()));
    }

    private function useDatabaseQueue(): void
    {
        config(['queue.default' => 'database']);
    }

    private function lead(): NewLead
    {
        $e = new \App\Models\Enquiry(['name' => 'Neema', 'email' => 'neema@example.test', 'message' => 'Hello, more details please.', 'source' => 'contact_form', 'type_label' => 'General enquiry']);
        $e->forceFill(['route' => 'general', 'status' => 'new', 'consent_at' => now()])->save();

        return new NewLead($e);
    }

    public function test_the_schedule(): void
    {
        $events = collect(app(Schedule::class)->events())->mapWithKeys(fn ($e) => [($e->description ?: $e->command) => $e]);
        $find = fn (string $needle) => $events->first(fn ($e, $k) => str_contains($k, $needle));

        $this->assertSame('* * * * *', $find('heartbeat')->expression);
        $this->assertSame('* * * * *', $find('queue:work')->expression);
        $this->assertStringContainsString('--stop-when-empty', $find('queue:work')->command);
        $this->assertSame('0 9 * * *', $events->first(fn ($e, $k) => str_ends_with($k, 'rates:fetch'))->expression);
        $this->assertSame('0 12 * * *', $find('rates:fetch --retry')->expression);
        $this->assertSame('0 3 * * *', $find('applications:clean')->expression);
        $this->assertSame('0 4 * * 0', $find('auth:clear-resets')->expression);
        $this->assertSame('10 4 * * 0', $find('queue:prune-failed --hours=720')->expression);
        $this->assertSame('15 3 * * *', $find('brochures:clean')->expression); // B16
        $this->assertSame('30 3 * * *', $find('privacy:clean')->expression);   // B18
        foreach (['rates:fetch', 'applications:clean', 'auth:clear-resets', 'brochures:clean', 'privacy:clean'] as $c) {
            $this->assertSame('Africa/Dar_es_Salaam', $find($c)->timezone);
        }
        // queue worker runs last, so daily jobs never wait behind it
        $this->assertStringContainsString('queue:work', collect(app(Schedule::class)->events())->last()->command);
    }

    private function heartbeat(): void
    {
        collect(app(Schedule::class)->events())->first(fn ($e) => $e->description === 'heartbeat')->run($this->app);
    }

    public function test_each_schedule_run_records_that_cron_works(): void
    {
        $this->assertFalse(CronStatus::running());
        $this->heartbeat();
        $this->assertTrue(CronStatus::running());
        $this->travel(16)->minutes();
        $this->assertFalse(CronStatus::running());
    }

    public function test_rate_retry_only_runs_after_a_failed_morning_attempt(): void
    {
        Http::fake(['bot.go.tz/*' => Http::response('Service unavailable', 503)]);
        $this->artisan('rates:fetch --retry')->assertSuccessful();
        Http::assertNothingSent();

        $this->artisan('rates:fetch')->assertFailed();
        $this->assertSame(today()->toDateString(), Cache::get(FetchExchangeRate::FAILED_KEY));
        $this->artisan('rates:fetch --retry')->assertFailed();
        Http::assertSentCount(2);

        $this->travel(1)->days();
        $this->artisan('rates:fetch --retry')->assertSuccessful(); // yesterday's failure doesn't count
        Http::assertSentCount(2);
    }

    public function test_clean_up_deletes_only_applications_rejected_over_a_month_ago_with_photos(): void
    {
        $old = $this->application('rejected', 40, photo: true);
        $recent = $this->application('rejected', 10, photo: true);
        $approved = $this->application('approved', 90);
        $pending = $this->application('more_info_needed', 90);
        $submitted = $this->application('submitted', null);

        $this->artisan('applications:clean')->expectsOutput('Deleted 1 rejected application(s).')->assertSuccessful();

        $this->assertModelMissing($old);
        foreach ([$recent, $approved, $pending, $submitted] as $kept) {
            $this->assertModelExists($kept);
        }
        Storage::disk('uploads')->assertMissing(preg_replace('/-800\.webp$/', '-400.webp', $old->photo_path));
        Storage::disk('uploads')->assertMissing($old->photo_path);
        Storage::disk('uploads')->assertExists($recent->photo_path);
        $this->assertSame(1, DB::table('activity_log')->where('action', 'agent_application.cleaned')->count());
    }

    public function test_without_cron_the_daily_clean_up_also_covers_brochures_and_privacy(): void
    {
        // an old unconfirmed newsletter sign-up and an unused saved brochure (B16, B18)
        $sub = new \App\Models\NewsletterSubscriber(['email' => 'old@example.test', 'source' => 'home']);
        $sub->forceFill(['consent_at' => now()->subDays(40), 'unsubscribe_token' => str_repeat('a', 48), 'created_at' => now()->subDays(40)])->save();
        \Illuminate\Support\Facades\File::ensureDirectoryExists(\App\Support\Brochure::dir());
        $pdf = \App\Support\Brochure::dir().'/999-en-old.pdf';
        file_put_contents($pdf, 'x');
        touch($pdf, now()->subDays(40)->getTimestamp());

        $this->actingAs($this->user('admin'))->get('/admin')->assertOk();

        $this->assertModelMissing($sub);
        $this->assertFileDoesNotExist($pdf);
    }

    public function test_dashboard_runs_the_clean_up_once_a_day_when_cron_is_not_running(): void
    {
        $admin = $this->user('admin');
        $old = $this->application('rejected', 40);
        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->assertModelMissing($old);

        $old2 = $this->application('rejected', 40);
        $this->get('/admin')->assertOk();
        $this->assertModelExists($old2); // already done today

        $this->travel(1)->days();
        $this->get('/admin')->assertOk();
        $this->assertModelMissing($old2);
    }

    public function test_dashboard_leaves_the_clean_up_to_cron_when_cron_runs(): void
    {
        CronStatus::touch();
        $old = $this->application('rejected', 40);
        $this->actingAs($this->user('agent'))->get('/agent')->assertOk();
        $this->assertModelExists($old);
    }

    public function test_emails_wait_for_the_schedule_when_cron_runs(): void
    {
        $this->useDatabaseQueue();
        CronStatus::touch();
        Mailer::send('info@masakigreenrealty.co.tz', $this->lead());
        $this->app->terminate();
        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertCount(0, $this->sentEmails());

        // what the scheduled worker runs (it starts as its own process on the server)
        Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 240, '--tries' => 3]);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertCount(1, $this->sentEmails());
    }

    public function test_without_cron_emails_go_out_right_after_the_page(): void
    {
        $this->useDatabaseQueue();
        Mailer::send('info@masakigreenrealty.co.tz', $this->lead());
        $this->assertSame(1, DB::table('jobs')->count()); // not during the request…
        $this->app->terminate();                         // …but straight after it
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame('info@masakigreenrealty.co.tz', $this->sentEmails()[0]->getTo()[0]->getAddress());
    }

    public function test_failed_emails_retry_three_times_then_show_with_try_again(): void
    {
        $this->useDatabaseQueue();
        CronStatus::touch();
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.scheme' => 'smtp', 'mail.mailers.smtp.timeout' => 2, 'mail.mailers.smtp.password' => 'Secret-Pass-123']);
        Mailer::send('info@masakigreenrealty.co.tz', $this->lead());

        foreach ([1, 2, 3] as $try) {
            Artisan::call('queue:work', ['--stop-when-empty' => true]);
            $this->travel(16)->minutes();
            CronStatus::touch();
        }
        $this->assertSame(0, DB::table('jobs')->count());
        $failed = FailedEmails::all();
        $this->assertCount(1, $failed);
        $this->assertSame('New enquiry (office)', $failed[0]->email);
        $this->assertSame('info@masakigreenrealty.co.tz', $failed[0]->to);
        $this->assertStringNotContainsString('Secret-Pass-123', $failed[0]->reason);

        $super = $this->user('super_admin');
        $this->actingAs($super)->get('/admin/email')->assertOk()->assertSee('Failed emails')->assertSee('New enquiry (office)')->assertSee('Running');

        // mail server fixed: Try again
        config(['mail.default' => 'array']);
        $this->post("/admin/email/failed/{$failed[0]->uuid}/retry")->assertRedirect()->assertSessionHas('status');
        $this->assertCount(0, FailedEmails::all());
        $this->assertSame(1, DB::table('jobs')->count());
        Artisan::call('queue:work', ['--stop-when-empty' => true]);
        $this->assertCount(1, $this->sentEmails());

        $this->post('/admin/email/failed/00000000-0000-0000-0000-000000000000/retry')->assertNotFound();
        $this->flushSession();
        $this->actingAs($this->user('admin'))->post('/admin/email/failed/retry')->assertForbidden();
    }

    public function test_email_page_shows_cron_not_running(): void
    {
        $this->actingAs($this->user('super_admin'))->get('/admin/email')->assertOk()
            ->assertSee('Not running')->assertSee('The schedule has never run.')->assertSee('No failed emails.');
    }

    public function test_password_reset_never_shows_an_error_when_the_mail_server_is_down(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1, 'mail.mailers.smtp.scheme' => 'smtp', 'mail.mailers.smtp.timeout' => 2]);
        $admin = $this->user('admin');
        $this->post('/admin/forgot-password', ['email' => $admin->email])->assertRedirect()->assertSessionHasNoErrors();
        $this->postJson('/api/auth/forgot-password', ['email' => $admin->email])->assertOk();
    }

    public function test_test_email_is_still_sent_straight_away(): void
    {
        $this->useDatabaseQueue();
        CronStatus::touch();
        $this->actingAs($this->user('super_admin'))->post('/admin/email/test', ['to' => 'kennedy@example.test'])->assertSessionHas('status');
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertCount(1, $this->sentEmails());
        $this->assertFalse(new TestEmail instanceof \Illuminate\Contracts\Queue\ShouldQueue);
    }
}
