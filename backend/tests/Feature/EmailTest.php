<?php

namespace Tests\Feature;

use App\Models\AgentApplication;
use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;
use App\Notifications\AgentApplicationUpdate;
use App\Notifications\EnquiryReceived;
use App\Notifications\LeadForAgent;
use App\Notifications\ListingReviewed;
use App\Notifications\NewLead;
use App\Notifications\StaffAlert;
use App\Notifications\TestEmail;
use Database\Seeders\AmenitySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** Emails (B11; DEC-049, DEC-080, DEC-104, DEC-105). */
class EmailTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_BOX = 'admin@masakigreenrealty.co.tz';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, AmenitySeeder::class, PriceDisplayOptionSeeder::class]);
        Notification::fake();
        Storage::fake('uploads');
    }

    private function user(string $role, string $status = 'active'): User
    {
        $u = User::factory()->create(['password' => 'correct-horse-1']);
        $u->forceFill(['role' => $role, 'status' => $status])->save();

        return $u;
    }

    private function listing(string $tx = 'sale', ?User $agent = null, string $publication = 'published'): Property
    {
        $p = Property::createWith([
            'category_id' => Category::where('slug', 'residential')->value('id'),
            'location_id' => Location::where('area', 'Masaki')->value('id'),
            'transaction' => $tx, 'rent_term' => $tx === 'rent' ? 'month' : null, 'price' => 1000, 'currency' => 'USD',
            'price_display_option_id' => PriceDisplayOption::where('code', 'fixed')->value('id'),
            'bedrooms' => 3, 'bathrooms' => 2, 'availability' => 'available',
        ], ['title' => 'Sea View House', 'highlights' => []], [], $agent, $agent ?? User::factory()->create(), $publication);
        $p->forceFill(['published_at' => $publication === 'published' ? now() : null])->save();

        return $p;
    }

    private function enquiry(array $over = []): void
    {
        $this->postJson('/api/enquiries', array_merge([
            'name' => 'Neema Mushi', 'email' => 'neema@example.test', 'phone' => '+255 712 000 111',
            'type' => 'Renting a property', 'message' => 'Looking for a 3 bedroom apartment.', 'consent' => true,
        ], $over))->assertCreated();
    }

    /** Render a notification sent on demand to $to and return [MailMessage, html]. */
    private function sentTo(string $to, string $class): array
    {
        $found = null;
        Notification::assertSentOnDemand($class, function ($n, $channels, $notifiable) use ($to, &$found) {
            if ($notifiable->routes['mail'] === $to) { $found = $n; return true; }
            return false;
        });
        $mail = $found->toMail(new AnonymousNotifiable);

        return [$mail, (string) $mail->render()];
    }

    public function test_enquiry_emails_the_mailbox_with_reply_to_the_visitor_and_confirms_to_the_visitor(): void
    {
        $this->enquiry();
        [$lead, $html] = $this->sentTo('rentals@masakigreenrealty.co.tz', NewLead::class);
        $this->assertSame([['neema@example.test', 'Neema Mushi']], $lead->replyTo);
        $this->assertStringContainsString('neema@example.test', $html);
        $this->assertStringContainsString('+255 712 000 111', $html);
        $this->assertStringContainsString('/admin/enquiries/', $html);

        [$ok, $html] = $this->sentTo('neema@example.test', EnquiryReceived::class);
        $this->assertSame("We've received your enquiry", $ok->subject);
        $this->assertStringContainsString('Looking for a 3 bedroom apartment.', $html);
        $this->assertStringContainsString('Masaki Green Realty Limited', $html); // branded footer
        $this->assertStringContainsString('masaki-logo-email-320w.png', $html);
        Notification::assertSentOnDemandTimes(NewLead::class, 1);
    }

    public function test_no_visitor_confirmation_without_email_and_no_reply_to(): void
    {
        $this->enquiry(['email' => null, 'type' => 'Property management']);
        Notification::assertSentOnDemandTimes(EnquiryReceived::class, 0);
        [$lead] = $this->sentTo('management@masakigreenrealty.co.tz', NewLead::class);
        $this->assertSame([], $lead->replyTo);
    }

    public function test_agent_copy_never_contains_visitor_contact_details(): void
    {
        $agent = $this->user('agent');
        $p = $this->listing('rent', $agent);
        $this->enquiry(['type' => null, 'property' => $p->reference]);

        Notification::assertSentTo($agent, LeadForAgent::class, function (LeadForAgent $n) use ($agent, $p) {
            $html = (string) $n->toMail($agent)->render();
            $text = implode(' ', $n->toMail($agent)->introLines).' '.implode(' ', $n->toMail($agent)->outroLines);
            foreach ([$html, $text] as $body) {
                $this->assertStringNotContainsString('neema@example.test', $body);
                $this->assertStringNotContainsString('712 000 111', $body);
            }
            $this->assertStringContainsString($p->reference, $html);
            $this->assertStringContainsString('/agent/enquiries/', $html);
            $this->assertSame([], $n->toMail($agent)->replyTo);

            return true;
        });
        $this->sentTo('rentals@masakigreenrealty.co.tz', NewLead::class);
    }

    public function test_company_listing_enquiry_sends_no_agent_copy(): void
    {
        // Suspended agents' listings are hidden (B5), so they can't receive enquiries at all.
        $company = $this->listing('sale', null);
        $this->enquiry(['type' => null, 'property' => $company->reference]);
        Notification::assertSentTimes(LeadForAgent::class, 0);
        $this->sentTo('sales@masakigreenrealty.co.tz', NewLead::class);
    }

    public function test_spam_and_invalid_enquiries_send_nothing(): void
    {
        $this->postJson('/api/enquiries', ['name' => 'Bot', 'email' => 'b@example.test', 'type' => 'General enquiry', 'message' => 'spam spam spam', 'consent' => true, 'website' => 'x'])->assertCreated();
        $this->postJson('/api/enquiries', ['name' => 'X'])->assertUnprocessable();
        Notification::assertNothingSent();
    }

    public function test_reassigning_to_an_agent_sends_them_a_copy_once(): void
    {
        $admin = $this->user('admin');
        $agent = $this->user('agent');
        $this->enquiry();
        $e = Enquiry::sole();
        $this->actingAs($admin)->post("/admin/enquiries/{$e->id}/reassign", ['assigned_to' => $agent->id]);
        $this->post("/admin/enquiries/{$e->id}/reassign", ['assigned_to' => $agent->id]); // same person again
        Notification::assertSentToTimes($agent, LeadForAgent::class, 1);
        Notification::assertSentTo($agent, LeadForAgent::class, fn ($n) => $n->assigned
            && ! str_contains((string) $n->toMail($agent)->render(), 'neema@example.test'));
        // assigning to an admin sends no agent copy
        $other = $this->user('admin');
        $this->post("/admin/enquiries/{$e->id}/reassign", ['assigned_to' => $other->id]);
        Notification::assertNothingSentTo($other);
    }

    public function test_listing_submitted_and_changed_alert_admin_mailbox(): void
    {
        $agent = $this->user('agent');
        $draft = $this->listing('sale', $agent, 'draft');
        $this->actingAs($agent)->post("/agent/listings/{$draft->id}/submit")->assertRedirect();
        [$m, $html] = $this->sentTo(self::ADMIN_BOX, StaffAlert::class);
        $this->assertSame('Listing waiting for approval: '.$draft->reference, $m->subject);
        $this->assertStringContainsString('/admin/listings/'.$draft->id.'/edit', $html);
    }

    public function test_admin_decision_emails_the_agent_but_not_an_admin_reviewing_own_listing(): void
    {
        $admin = $this->user('admin');
        $agent = $this->user('agent');
        $p = $this->listing('sale', $agent, 'pending_review');
        $this->actingAs($admin)->post("/admin/listings/{$p->id}/send-back", ['comment' => 'Please add more photos.'])->assertRedirect();
        Notification::assertSentTo($agent, ListingReviewed::class, fn ($n) => ! $n->approved
            && str_contains((string) $n->toMail($agent)->render(), 'Please add more photos.'));

        $p->forceFill(['publication' => 'pending_review'])->save();
        $this->post("/admin/listings/{$p->id}/approve")->assertRedirect();
        Notification::assertSentTo($agent, ListingReviewed::class, fn ($n) => $n->approved
            && str_contains((string) $n->toMail($agent)->render(), '/property/'.$p->fresh()->slug));

        $own = $this->listing('sale', $admin, 'pending_review');
        $this->post("/admin/listings/{$own->id}/approve")->assertRedirect();
        Notification::assertNothingSentTo($admin);
    }

    public function test_agent_application_alerts_admin_mailbox_and_applicant(): void
    {
        $this->postJson('/api/agent-applications', [
            'name' => 'Amina Juma', 'email' => 'amina@example.test', 'phone' => '+255 712 345 678', 'accept_terms' => true,
        ])->assertCreated();
        $this->sentTo('amina@example.test', AgentApplicationUpdate::class);
        [$m, $html] = $this->sentTo(self::ADMIN_BOX, StaffAlert::class);
        $this->assertSame('New agent application: Amina Juma', $m->subject);
        $this->assertStringContainsString('/admin/agents/applications/'.AgentApplication::sole()->id, $html);
    }

    public function test_mail_failure_is_logged_and_the_enquiry_is_kept(): void
    {
        Notification::swap(new class extends \Illuminate\Support\Testing\Fakes\NotificationFake {
            public function sendNow($notifiables, $notification, ?array $channels = null) { throw new RuntimeException('SMTP down'); }
            public function send($notifiables, $notification) { throw new RuntimeException('SMTP down'); }
        });
        Log::spy();
        $this->enquiry();
        $this->assertSame(1, Enquiry::count());
        Log::shouldHaveReceived('error')->withArgs(fn ($msg) => str_starts_with($msg, 'Email not sent'))->atLeast()->once();
    }

    public function test_super_admin_test_email_page(): void
    {
        $super = $this->user('super_admin');
        $this->actingAs($super)->get('/admin/email')->assertOk()->assertSee('Send a test email')->assertDontSee((string) config('mail.mailers.smtp.password') ?: 'NO-PASSWORD-SET-XYZ');
        $this->post('/admin/email/test', ['to' => 'kennedy@example.test'])->assertRedirect()->assertSessionHas('status');
        Notification::assertSentOnDemand(TestEmail::class, fn ($n, $c, $notifiable) => $notifiable->routes['mail'] === 'kennedy@example.test');
        $this->post('/admin/email/test', ['to' => 'not-an-email'])->assertSessionHasErrors('to');

        $this->flushSession();
        foreach (['admin', 'agent'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/email')->assertForbidden();
            $this->flushSession();
        }
    }

    public function test_test_email_failure_shows_the_reason_without_the_password(): void
    {
        config(['mail.mailers.smtp.password' => 'Secret-Pass-123']);
        Notification::swap(new class extends \Illuminate\Support\Testing\Fakes\NotificationFake {
            public function send($notifiables, $notification) { throw new RuntimeException('Authentication failed for user with Secret-Pass-123'); }
            public function sendNow($notifiables, $notification, ?array $channels = null) { $this->send($notifiables, $notification); }
        });
        $super = $this->user('super_admin');
        $res = $this->actingAs($super)->post('/admin/email/test', ['to' => 'kennedy@example.test'])->assertSessionHasErrors('to');
        $msg = session('errors')->first('to');
        $this->assertStringContainsString('Authentication failed', $msg);
        $this->assertStringNotContainsString('Secret-Pass-123', $msg);
    }
}
