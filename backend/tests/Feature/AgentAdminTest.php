<?php

namespace Tests\Feature;

use App\Models\AgentApplication;
use App\Models\AgentDisplaySetting;
use App\Models\AgentProfile;
use App\Models\User;
use App\Notifications\AgentApplicationUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Admin review of agent applications, agent management and public profiles (B4). */
class AgentAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        Notification::fake();
    }

    private function user(string $role, string $status = 'active', array $attrs = []): User
    {
        $user = User::factory()->create(['password' => 'correct-horse-1'] + $attrs);
        $user->forceFill(['role' => $role, 'status' => $status])->save();

        return $user;
    }

    private function application(string $status = 'submitted', array $attrs = []): AgentApplication
    {
        $a = new AgentApplication(array_merge([
            'name' => 'Amina Juma', 'email' => 'amina@example.test', 'phone' => '+255 712 345 678',
            'photo_path' => 'agents/applications/amina.jpg', 'bio' => 'Bio text', 'areas' => 'Masaki', 'specialty' => 'Rentals',
            'agreed_terms_at' => now(),
        ], $attrs));
        $a->status = $status;
        $a->save();

        return $a;
    }

    private function emailed(string $event, ?callable $check = null): void
    {
        Notification::assertSentTo(new AnonymousNotifiable, AgentApplicationUpdate::class,
            fn ($n, $ch, $to) => $to->routes['mail'] === 'amina@example.test' && $n->event === $event && (! $check || $check($n)));
    }

    public static function staffWhoMayReview(): array
    {
        return [['super_admin'], ['admin']];
    }

    #[DataProvider('staffWhoMayReview')]
    public function test_super_admins_and_admins_see_the_queue_and_an_application(string $role): void
    {
        $a = $this->application();
        $this->application('approved', ['email' => 'old@example.test', 'name' => 'Old Approved']);
        $this->actingAs($this->user($role))
            ->get('/admin/agents/applications')->assertOk()->assertSee('Amina Juma')->assertDontSee('Old Approved');
        $this->get('/admin/agents/applications?status=approved')->assertOk()->assertSee('Old Approved');
        $this->get('/admin/agents/applications/'.$a->id)->assertOk()->assertSee('amina@example.test')->assertSee('Approve and create agent account');
    }

    public function test_agents_clients_suspended_admins_and_guests_cannot_review(): void
    {
        $a = $this->application();
        $this->get('/admin/agents/applications')->assertRedirect(route('admin.login'));
        foreach ([$this->user('agent'), $this->user('client')] as $user) {
            $this->actingAs($user)->get('/admin/agents/applications')->assertForbidden();
            $this->post('/admin/agents/applications/'.$a->id.'/approve')->assertForbidden();
            $this->get('/admin/agents')->assertForbidden();
        }
        // suspended: signed out and sent to the sign-in page (B15)
        $this->actingAs($this->user('admin', 'suspended'))->post('/admin/agents/applications/'.$a->id.'/approve')->assertRedirect(route('admin.login'));
        $this->assertGuest();
        $this->assertSame('submitted', $a->fresh()->status);
        $this->assertDatabaseMissing('users', ['email' => 'amina@example.test']);
    }

    public function test_mark_under_review_emails_the_applicant_and_logs_it(): void
    {
        $a = $this->application();
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/agents/applications/'.$a->id.'/review')->assertRedirect();
        $a->refresh();
        $this->assertSame('under_review', $a->status);
        $this->assertSame($admin->id, $a->reviewed_by);
        $this->emailed('under_review');
        $this->assertDatabaseHas('activity_log', ['user_id' => $admin->id, 'action' => 'agent_application.under_review', 'subject_id' => $a->id]);
    }

    public function test_request_more_info_sends_a_private_update_link(): void
    {
        $a = $this->application('under_review');
        $this->actingAs($this->user('admin'))->post('/admin/agents/applications/'.$a->id.'/request-info', ['note' => ''])->assertSessionHasErrors('note');
        $this->post('/admin/agents/applications/'.$a->id.'/request-info', ['note' => 'Please list your areas.'])->assertRedirect();
        $a->refresh();
        $this->assertSame('more_info_needed', $a->status);
        $this->assertSame('Please list your areas.', $a->admin_note);
        $this->emailed('more_info_needed', fn ($n) => str_contains($n->link, '/become-an-agent/update/'.$a->id.'?expires=')
            && str_contains($n->toMail(new AnonymousNotifiable)->render(), 'Please list your areas.'));
    }

    public function test_reject_needs_a_reason_which_is_emailed(): void
    {
        $a = $this->application();
        $this->actingAs($this->user('admin'))->post('/admin/agents/applications/'.$a->id.'/reject', [])->assertSessionHasErrors('reason');
        $this->assertSame('submitted', $a->fresh()->status);
        $this->post('/admin/agents/applications/'.$a->id.'/reject', ['reason' => 'We are not recruiting in that area yet.'])->assertRedirect();
        $this->assertSame('rejected', $a->fresh()->status);
        $this->emailed('rejected', fn ($n) => str_contains($n->toMail(new AnonymousNotifiable)->render(), 'not recruiting in that area'));
    }

    public function test_approval_creates_the_agent_account_profile_and_settings_and_sends_a_set_password_link(): void
    {
        $a = $this->application('under_review');
        $admin = $this->user('super_admin');
        $this->actingAs($admin)->post('/admin/agents/applications/'.$a->id.'/approve')->assertRedirect();

        $agent = User::where('email', 'amina@example.test')->sole();
        $this->assertSame('agent', $agent->role);
        $this->assertSame('active', $agent->status);
        $this->assertNull($agent->password);
        $this->assertSame('+255 712 345 678', $agent->phone);

        $profile = $agent->agentProfile;
        $this->assertSame('amina-juma', $profile->slug);
        $this->assertSame('agents/applications/amina.jpg', $profile->photo_path);
        $this->assertSame('Rentals', $profile->specialty);

        $display = $agent->agentDisplay;
        $this->assertTrue($display->show_name && $display->show_photo && $display->show_bio);
        $this->assertFalse($display->show_phone || $display->show_email);

        $a->refresh();
        $this->assertSame('approved', $a->status);
        $this->assertSame($agent->id, $a->user_id);
        $this->assertDatabaseHas('activity_log', ['user_id' => $admin->id, 'action' => 'agent.created', 'subject_id' => $agent->id]);

        // The emailed link lets the agent set a password and then sign in at /agent/login
        $link = null;
        $this->emailed('approved', function ($n) use (&$link) { $link = $n->link; return true; });
        $this->assertStringContainsString('/reset-password/', $link);
        $token = basename(parse_url($link, PHP_URL_PATH));
        $this->assertTrue(Password::broker()->tokenExists($agent, $token));

        auth()->logout();
        $this->post('/reset-password', ['token' => $token, 'email' => $agent->email, 'password' => 'agent-pass-123', 'password_confirmation' => 'agent-pass-123'])
            ->assertRedirect(route('agent.login'));
        $this->post('/agent/login', ['email' => $agent->email, 'password' => 'agent-pass-123'])->assertRedirect(route('agent.dashboard'));
    }

    public function test_second_agent_with_the_same_name_gets_a_unique_profile_address(): void
    {
        $admin = $this->user('admin');
        foreach (['one@example.test', 'two@example.test'] as $email) {
            $a = $this->application('submitted', ['email' => $email]);
            $this->actingAs($admin)->post('/admin/agents/applications/'.$a->id.'/approve')->assertRedirect();
        }
        $this->assertEqualsCanonicalizing(['amina-juma', 'amina-juma-2'], AgentProfile::pluck('slug')->all());
    }

    public function test_actions_follow_the_status_rules(): void
    {
        $admin = $this->user('admin');
        $approved = $this->application('approved');
        $this->actingAs($admin);
        foreach (['review', 'approve'] as $action) {
            $this->post("/admin/agents/applications/{$approved->id}/{$action}")->assertStatus(409);
        }
        $this->post("/admin/agents/applications/{$approved->id}/reject", ['reason' => 'x'])->assertStatus(409);
        $this->post("/admin/agents/applications/{$approved->id}/request-info", ['note' => 'x'])->assertStatus(409);

        $waiting = $this->application('more_info_needed', ['email' => 'wait@example.test']);
        $this->post("/admin/agents/applications/{$waiting->id}/approve")->assertStatus(409);
        $this->post("/admin/agents/applications/{$waiting->id}/reject", ['reason' => 'No reply'])->assertRedirect();
    }

    public function test_approval_is_refused_if_an_account_already_exists_for_the_email(): void
    {
        $a = $this->application();
        User::factory()->create(['email' => 'amina@example.test']);
        $this->actingAs($this->user('admin'))->post('/admin/agents/applications/'.$a->id.'/approve')->assertSessionHasErrors('approve');
        $this->assertSame('submitted', $a->fresh()->status);
        $this->assertDatabaseCount('agent_profiles', 0);
    }

    private function approvedAgent(): User
    {
        $agent = $this->user('agent', 'active', ['email' => 'agent@example.test', 'name' => 'Joy Agent']);
        $profile = new AgentProfile(['display_name' => 'Joy Agent', 'phone' => '+255 700 000 001', 'photo_path' => 'agents/applications/joy.jpg', 'bio' => 'Joy bio', 'areas' => 'Oyster Bay', 'specialty' => 'Sales']);
        $profile->slug = 'joy-agent';
        $agent->agentProfile()->save($profile);
        $agent->agentDisplay()->save(new AgentDisplaySetting);

        return $agent;
    }

    public function test_suspend_blocks_sign_in_and_reactivate_restores_it(): void
    {
        $agent = $this->approvedAgent();
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/agents')->assertOk()->assertSee('Joy Agent');
        $this->post('/admin/agents/'.$agent->id.'/suspend')->assertRedirect();
        $this->assertSame('suspended', $agent->fresh()->status);
        $this->assertDatabaseHas('activity_log', ['action' => 'agent.suspended', 'subject_id' => $agent->id]);

        auth()->logout();
        $this->post('/agent/login', ['email' => $agent->email, 'password' => 'correct-horse-1'])->assertSessionHasErrors();
        $this->assertGuest();

        $this->actingAs($admin)->post('/admin/agents/'.$agent->id.'/reactivate')->assertRedirect();
        auth()->logout();
        $this->post('/agent/login', ['email' => $agent->email, 'password' => 'correct-horse-1'])->assertRedirect(route('agent.dashboard'));
    }

    public function test_a_signed_in_agent_is_shut_out_as_soon_as_they_are_suspended(): void
    {
        $agent = $this->approvedAgent();
        $this->actingAs($agent)->get('/agent')->assertOk();
        $agent->forceFill(['status' => 'suspended'])->save();
        $this->actingAs($agent->fresh())->get('/agent')->assertRedirect(route('agent.login')); // signed out (B15)
        $this->assertGuest();
    }

    public function test_only_agents_can_be_managed_on_the_agent_pages(): void
    {
        $other = $this->user('admin');
        $this->actingAs($this->user('admin'))->get('/admin/agents/'.$other->id)->assertNotFound();
        $this->post('/admin/agents/'.$other->id.'/suspend')->assertNotFound();
        $this->assertSame('active', $other->fresh()->status);
    }

    public function test_public_profile_shows_only_allowed_details(): void
    {
        $agent = $this->approvedAgent();
        $this->getJson('/api/agents/joy-agent')->assertOk()
            ->assertJsonPath('agent.name', 'Joy Agent')
            ->assertJsonPath('agent.bio', 'Joy bio')
            ->assertJsonPath('agent.phone', null)
            ->assertJsonPath('agent.email', null)
            ->assertJsonPath('agent.areas', 'Oyster Bay');
        $this->assertNotNull($this->getJson('/api/agents/joy-agent')->json('agent.photo_url'));

        $this->actingAs($this->user('admin'))->post('/admin/agents/'.$agent->id.'/display', ['show_phone' => '1', 'show_email' => '1', 'show_name' => '1'])->assertRedirect();
        $this->getJson('/api/agents/joy-agent')->assertOk()
            ->assertJsonPath('agent.phone', '+255 700 000 001')
            ->assertJsonPath('agent.email', 'agent@example.test')
            ->assertJsonPath('agent.bio', null)
            ->assertJsonPath('agent.photo_url', null);
        $this->assertDatabaseHas('activity_log', ['action' => 'agent.display_updated', 'subject_id' => $agent->id]);
    }

    public function test_public_profile_hidden_for_suspended_agents_and_unknown_addresses(): void
    {
        $agent = $this->approvedAgent();
        $agent->forceFill(['status' => 'suspended'])->save();
        $this->getJson('/api/agents/joy-agent')->assertNotFound();
        $this->getJson('/api/agents/nobody')->assertNotFound();
    }
}
