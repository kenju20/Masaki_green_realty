<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordEmail as ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

/** Staff sign-in (B3; DEC-065, DEC-083). */
class StaffAuthTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $attrs = []): User
    {
        $user = User::factory()->create(['password' => 'correct-horse-1'] + $attrs);
        $user->forceFill(['role' => $role, 'status' => $attrs['status'] ?? 'active'])->save();

        return $user;
    }

    public function test_super_admin_and_admin_sign_in_on_the_admin_page(): void
    {
        foreach (['super_admin', 'admin'] as $role) {
            $user = $this->user($role);
            $this->post('/admin/login', ['email' => $user->email, 'password' => 'correct-horse-1'])
                ->assertRedirect(route('admin.dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->assertNotNull($user->fresh()->last_login_at);
            $this->assertDatabaseHas('activity_log', ['user_id' => $user->id, 'action' => 'staff.login']);
            $this->post('/admin/logout')->assertRedirect(route('admin.login'));
            $this->assertGuest();
        }
    }

    public function test_agent_signs_in_on_the_agent_page(): void
    {
        $agent = $this->user('agent');
        $this->post('/agent/login', ['email' => $agent->email, 'password' => 'correct-horse-1'])
            ->assertRedirect(route('agent.dashboard'));
        $this->get('/agent')->assertOk()->assertSee('Agent');
    }

    public function test_people_cannot_sign_in_on_another_areas_page(): void
    {
        $agent = $this->user('agent');
        $admin = $this->user('admin');
        $client = $this->user('client');

        $this->post('/admin/login', ['email' => $agent->email, 'password' => 'correct-horse-1'])->assertSessionHasErrors('email');
        $this->post('/agent/login', ['email' => $admin->email, 'password' => 'correct-horse-1'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $client->email, 'password' => 'correct-horse-1'])->assertSessionHasErrors('email');
        $this->post('/agent/login', ['email' => $client->email, 'password' => 'correct-horse-1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_wrong_password_suspended_account_and_no_password_are_refused(): void
    {
        $admin = $this->user('admin');
        $suspended = $this->user('admin', ['status' => 'suspended']);
        $seeded = $this->user('super_admin');
        DB::table('users')->where('id', $seeded->id)->update(['password' => null]);

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $suspended->email, 'password' => 'correct-horse-1'])->assertSessionHasErrors('email');
        $this->post('/admin/login', ['email' => $seeded->email, 'password' => ''])->assertSessionHasErrors('password');
        $this->post('/admin/login', ['email' => $seeded->email, 'password' => 'anything-at-all'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_sign_in_locks_after_five_failed_attempts(): void
    {
        $admin = $this->user('admin');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong-password']);
        }
        // Even the right password is refused during the lockout
        $this->from('/admin/login')->followingRedirects()
            ->post('/admin/login', ['email' => $admin->email, 'password' => 'correct-horse-1'])
            ->assertSee('Too many sign-in attempts.');
        $this->assertGuest();
    }

    public function test_guests_are_sent_to_their_areas_sign_in_page(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/agent')->assertRedirect(route('agent.login'));
    }

    public function test_each_area_is_closed_to_other_roles(): void
    {
        $this->actingAs($this->user('agent'))->get('/admin')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/agent')->assertForbidden();
        $this->actingAs($this->user('client'))->get('/admin')->assertForbidden();
        $this->actingAs($this->user('admin', ['status' => 'suspended']))->get('/admin')->assertRedirect(route('admin.login')); // signed out (B15)
        $this->assertGuest();
    }

    public function test_signed_in_staff_opening_the_sign_in_page_go_to_their_dashboard(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/login')->assertRedirect(route('admin.dashboard'));
    }

    public function test_session_is_renewed_at_sign_in(): void
    {
        $admin = $this->user('admin');
        $this->get('/admin/login');
        $before = session()->getId();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'correct-horse-1']);
        $this->assertNotSame($before, session()->getId());
    }

    public function test_forgot_password_emails_only_people_of_that_area_and_always_answers_the_same(): void
    {
        Notification::fake();
        $agent = $this->user('agent');

        $this->post('/admin/forgot-password', ['email' => $agent->email])->assertSessionHas('status');
        $this->post('/admin/forgot-password', ['email' => 'nobody@example.test'])->assertSessionHas('status');
        Notification::assertNothingSent();

        $this->post('/agent/forgot-password', ['email' => $agent->email])->assertSessionHas('status');
        Notification::assertSentTo($agent, ResetPassword::class, function ($n) use ($agent) {
            return str_contains($n->toMail($agent)->actionUrl, '/reset-password/');
        });
    }

    public function test_staff_can_reset_their_password_and_go_to_their_sign_in_page(): void
    {
        $agent = $this->user('agent');
        $token = Password::createToken($agent);

        $this->get('/reset-password/'.$token.'?email='.urlencode($agent->email))->assertOk();
        $this->post('/reset-password', [
            'token' => $token, 'email' => $agent->email,
            'password' => 'a-brand-new-pass', 'password_confirmation' => 'a-brand-new-pass',
        ])->assertRedirect(route('agent.login'));

        $this->assertTrue(Hash::check('a-brand-new-pass', $agent->fresh()->password));
    }

    public function test_new_passwords_need_at_least_ten_characters(): void
    {
        $admin = $this->user('admin');
        $token = Password::createToken($admin);
        $this->post('/reset-password', ['token' => $token, 'email' => $admin->email, 'password' => 'short1', 'password_confirmation' => 'short1'])
            ->assertSessionHasErrors('password');
    }
}
