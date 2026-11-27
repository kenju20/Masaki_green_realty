<?php

namespace Tests\Feature;

use App\Models\AgentApplication;
use App\Models\Enquiry;
use App\Models\EnquiryNote;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Personal data requests and the daily privacy clean-up (B18, DEC-120). */
class PersonalDataTest extends TestCase
{
    use RefreshDatabase;

    private User $super;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        $this->super = $this->user('super_admin', 'super@example.test');
    }

    private function user(string $role, string $email, ?string $phone = null): User
    {
        $u = User::factory()->create(['email' => $email]);
        $u->forceFill(['role' => $role, 'status' => 'active', 'phone' => $phone])->save();

        return $u;
    }

    private function enquiry(array $attrs = []): Enquiry
    {
        $e = new Enquiry(['name' => 'Neema Mushi', 'email' => 'neema@example.test', 'phone' => '+255 712 345 678', 'message' => 'I would like to view the house.', 'source' => 'contact_form', 'type_label' => 'General enquiry']);
        $e->forceFill(array_merge(['route' => 'general', 'status' => 'new', 'consent_at' => now()], $attrs))->save();

        return $e;
    }

    private function note(Enquiry $e, string $text, $at = null): void
    {
        $n = new EnquiryNote(['note' => $text]);
        $n->forceFill(['enquiry_id' => $e->id, 'user_id' => $this->super->id, 'created_at' => $at ?? now(), 'updated_at' => $at ?? now()])->save();
    }

    /** One visitor's data in every place, plus someone else's that must stay. */
    private function people(): array
    {
        $client = $this->user('client', 'Neema@Example.test', '0712345678');
        $e1 = $this->enquiry();
        $e2 = $this->enquiry(['email' => null, 'phone' => '0712 345 678']); // same phone, other format
        $this->note($e1, 'Called her back about the viewing.');
        $sub = new NewsletterSubscriber(['email' => 'neema@example.test', 'source' => 'footer']);
        $sub->forceFill(['consent_at' => now(), 'confirmed_at' => now(), 'unsubscribe_token' => Str::random(48)])->save();
        Storage::disk('uploads')->put('agents/applications/neema-800.webp', 'x');
        $app = (new AgentApplication(['name' => 'Neema Mushi', 'email' => 'neema@example.test', 'phone' => '+255712345678', 'photo_path' => 'agents/applications/neema-800.webp', 'agreed_terms_at' => now()]));
        $app->forceFill(['status' => 'rejected'])->save();
        $other = $this->enquiry(['name' => 'Juma Ali', 'email' => 'juma@example.test', 'phone' => '+255 700 000 001']);

        return compact('client', 'e1', 'e2', 'sub', 'app', 'other');
    }

    public function test_the_super_admin_finds_everything_by_email_or_phone(): void
    {
        $p = $this->people();
        foreach (['NEEMA@example.test', '+255 712 345 678', '0712-345-678'] as $q) {
            $res = $this->actingAs($this->super)->post('/admin/personal-data/find', ['q' => $q])->assertOk();
            $res->assertSee('#'.$p['e1']->id)->assertDontSee('Juma Ali');
            if (str_contains($q, '@')) {
                $res->assertSee('Client accounts (1)')->assertSee('Enquiries (1)')->assertSee('Newsletter (1)')->assertSee('Agent applications (1)');
            } else {
                $res->assertSee('Client accounts (1)')->assertSee('Enquiries (2)')->assertSee('Newsletter (0)')->assertSee('Agent applications (1)');
            }
        }
        $this->actingAs($this->super)->post('/admin/personal-data/find', ['q' => 'nobody@example.test'])->assertSee('Nothing found');
        $this->actingAs($this->super)->post('/admin/personal-data/find', ['q' => '12345'])->assertSessionHasErrors('q');
        // searches never go in the address
        $this->actingAs($this->super)->get('/admin/personal-data?q=neema@example.test')->assertOk()->assertDontSee('Client accounts');
    }

    public function test_the_download_holds_their_data_and_our_notes(): void
    {
        $this->people();
        $res = $this->actingAs($this->super)->post('/admin/personal-data/download', ['q' => 'neema@example.test'])->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8');
        $this->assertStringContainsString('attachment; filename=personal-data-', $res->headers->get('Content-Disposition'));
        $data = json_decode($res->streamedContent(), true);
        $this->assertSame('Neema@Example.test', $data['client_accounts'][0]['email']); // as they typed it
        $this->assertSame('I would like to view the house.', $data['enquiries'][0]['message']);
        $this->assertSame('Called her back about the viewing.', $data['enquiries'][0]['notes_by_our_team'][0]['note']);
        $this->assertSame('neema@example.test', $data['newsletter'][0]['email']);
        $this->assertSame('Neema Mushi', $data['agent_applications'][0]['name']);
        $this->assertStringNotContainsString('Juma', $res->streamedContent());
        $this->assertStringNotContainsString('password', $res->streamedContent());
        $log = DB::table('activity_log')->where('action', 'personal_data.exported')->sole();
        $this->assertStringNotContainsString('neema', (string) $log->details); // the log says what, not who
    }

    public function test_delete_removes_the_person_and_keeps_everyone_else(): void
    {
        $p = $this->people();
        $this->actingAs($this->super)->post('/admin/personal-data/delete', ['q' => '+255712345678'])->assertSessionHasErrors('confirm');
        $this->actingAs($this->super)->post('/admin/personal-data/delete', ['q' => '+255712345678', 'confirm' => 'delete'])->assertSessionHasErrors('confirm');
        $this->assertNotNull($p['client']->fresh());

        $this->actingAs($this->super)->post('/admin/personal-data/delete', ['q' => 'neema@example.test', 'confirm' => 'DELETE'])
            ->assertRedirect('/admin/personal-data')->assertSessionHas('status');

        $this->assertNull(User::find($p['client']->id));
        $e1 = $p['e1']->fresh();
        $this->assertSame([Enquiry::ANONYMISED_NAME, null, null, '(Removed.)'], [$e1->name, $e1->email, $e1->phone, $e1->message]);
        $this->assertSame('new', $e1->status); // counts in reports stay
        $this->assertSame(0, EnquiryNote::where('enquiry_id', $e1->id)->count());
        $this->assertNull(NewsletterSubscriber::find($p['sub']->id));
        $this->assertNull(AgentApplication::find($p['app']->id));
        Storage::disk('uploads')->assertMissing('agents/applications/neema-800.webp');
        // found by phone only, so not part of an email request
        $this->assertSame('Neema Mushi', $p['e2']->fresh()->name);
        $this->assertSame('Juma Ali', $p['other']->fresh()->name);
        $log = DB::table('activity_log')->where('action', 'personal_data.erased')->sole();
        $this->assertSame(['client_accounts' => 1, 'enquiries' => 1, 'newsletter' => 1, 'agent_applications' => 1], json_decode($log->details, true));

        // the phone request removes the rest
        $this->actingAs($this->super)->post('/admin/personal-data/delete', ['q' => '0712 345 678', 'confirm' => 'DELETE']);
        $this->assertTrue($p['e2']->fresh()->isAnonymised());
        $this->assertSame('Juma Ali', $p['other']->fresh()->name);
    }

    public function test_staff_and_agents_are_not_touched(): void
    {
        $agent = $this->user('agent', 'agent@example.test', '+255 711 111 111');
        $this->actingAs($this->super)->post('/admin/personal-data/delete', ['q' => 'agent@example.test', 'confirm' => 'DELETE']);
        $this->assertNotNull($agent->fresh());
        $this->actingAs($this->super)->post('/admin/personal-data/delete', ['q' => 'super@example.test', 'confirm' => 'DELETE']);
        $this->assertNotNull($this->super->fresh());
    }

    public function test_old_closed_enquiries_are_anonymised_after_24_months(): void
    {
        $old = fn (string $status) => tap($this->enquiry(['status' => $status]), fn ($e) => DB::table('enquiries')->where('id', $e->id)->update(['updated_at' => now()->subMonths(25)]));
        $closed = $old('closed');
        $converted = $old('converted');
        $open = $old('pending_follow_up');            // still being handled
        $recent = $this->enquiry(['status' => 'closed']); // closed recently
        $noted = $old('closed');
        $this->note($noted, 'Client may come back next year.', now()->subMonths(3)); // recent activity
        $alreadyOld = $this->note($closed, 'Old note', now()->subMonths(30));

        $this->artisan('privacy:clean')->assertSuccessful();

        $this->assertTrue($closed->fresh()->isAnonymised());
        $this->assertSame(0, EnquiryNote::where('enquiry_id', $closed->id)->count());
        $this->assertTrue($converted->fresh()->isAnonymised());
        $this->assertFalse($open->fresh()->isAnonymised());
        $this->assertFalse($recent->fresh()->isAnonymised());
        $this->assertFalse($noted->fresh()->isAnonymised());
        $this->assertSame(5, Enquiry::count()); // nothing deleted
        $this->assertDatabaseHas('activity_log', ['action' => 'privacy.cleaned']);
    }

    public function test_newsletter_sign_ups_not_confirmed_in_30_days_are_deleted(): void
    {
        $make = function (string $email, $created, $confirmed = null, $unsub = null) {
            $s = new NewsletterSubscriber(['email' => $email, 'source' => 'home']);
            $s->forceFill(['consent_at' => $created, 'confirmed_at' => $confirmed, 'unsubscribed_at' => $unsub, 'unsubscribe_token' => Str::random(48), 'created_at' => $created])->save();

            return $s;
        };
        $stale = $make('stale@example.test', now()->subDays(31));
        $fresh = $make('fresh@example.test', now()->subDays(5));
        $confirmed = $make('ok@example.test', now()->subDays(90), now()->subDays(89));
        $unsubscribed = $make('gone@example.test', now()->subDays(90), null, now()->subDays(60)); // kept so we never email them again

        $this->artisan('privacy:clean')->assertSuccessful();

        $this->assertNull(NewsletterSubscriber::find($stale->id));
        $this->assertNotNull(NewsletterSubscriber::find($fresh->id));
        $this->assertNotNull(NewsletterSubscriber::find($confirmed->id));
        $this->assertNotNull(NewsletterSubscriber::find($unsubscribed->id));
    }
}
