<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordEmail as ResetPassword;
use App\Notifications\VerifyEmailMessage as VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/** Client accounts API for the React site (B3; DEC-016, DEC-033). */
class ClientAuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Same-domain React requests (Sanctum stateful)
        $this->withHeader('Referer', 'http://localhost');
    }

    private function client(array $attrs = []): User
    {
        // Factory users are verified clients (role and status come from the column defaults)
        return User::factory()->create(['password' => 'correct-horse-1'] + $attrs)->fresh();
    }

    public function test_register_creates_an_unverified_client_and_sends_the_verification_email(): void
    {
        Notification::fake();
        $this->postJson('/api/auth/register', [
            'name' => 'Asha', 'email' => 'asha@example.test', 'phone' => '+255 700 000 000',
            'password' => 'long-enough-1', 'password_confirmation' => 'long-enough-1',
            'accept_privacy' => true, 'role' => 'super_admin',
        ])->assertCreated();

        $user = User::where('email', 'asha@example.test')->first();
        $this->assertSame('client', $user->role);           // role in the request is ignored
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertGuest();
    }

    public function test_register_needs_privacy_consent_and_a_long_password(): void
    {
        $this->postJson('/api/auth/register', ['name' => 'A', 'email' => 'a@example.test', 'password' => 'short', 'password_confirmation' => 'short'])
            ->assertJsonValidationErrors(['password', 'accept_privacy']);
    }

    public function test_unverified_clients_cannot_sign_in_yet(): void
    {
        $user = $this->client(['email_verified_at' => null]);
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'correct-horse-1'])
            ->assertForbidden()->assertJson(['needs_verification' => true]);
        $this->assertGuest();
    }

    public function test_verified_client_signs_in_sees_profile_and_signs_out(): void
    {
        $user = $this->client();
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'correct-horse-1'])
            ->assertOk()->assertJsonPath('user.email', $user->email);
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('user.email_verified', true);
        $this->postJson('/api/auth/logout')->assertOk();
        $this->assertGuest('web');
    }

    public function test_staff_cannot_use_the_client_sign_in(): void
    {
        $admin = $this->client();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->postJson('/api/auth/login', ['email' => $admin->email, 'password' => 'correct-horse-1'])->assertJsonValidationErrors('email');
    }

    public function test_client_sign_in_locks_after_five_failed_attempts(): void
    {
        $user = $this->client();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }
        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => 'correct-horse-1'])
            ->assertJsonValidationErrors(['email' => 'Too many sign-in attempts']);
    }

    public function test_verification_link_marks_the_email_verified(): void
    {
        $user = $this->client(['email_verified_at' => null]);
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

        $this->get($url)->assertRedirect(rtrim(config('app.url'), '/').'/account?verified=1');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verification_link_must_be_signed_and_match_the_email(): void
    {
        $user = $this->client(['email_verified_at' => null]);
        $this->get('/api/auth/email/verify/'.$user->id.'/'.sha1($user->email))->assertForbidden();
        $bad = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('other@example.test')]);
        $this->get($bad)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_verification_email_can_be_sent_again(): void
    {
        Notification::fake();
        $user = $this->client(['email_verified_at' => null]);
        $this->postJson('/api/auth/email/resend', ['email' => $user->email])->assertOk();
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_profile_update_and_email_change_needs_reverifying(): void
    {
        Notification::fake();
        $user = $this->client();
        $this->actingAs($user)->putJson('/api/auth/profile', ['name' => 'New Name', 'email' => $user->email, 'phone' => '+255 711 111 111'])
            ->assertOk()->assertJsonPath('user.name', 'New Name')->assertJsonPath('email_verification_sent', false);

        $this->actingAs($user->fresh())->putJson('/api/auth/profile', ['name' => 'New Name', 'email' => 'changed@example.test'])
            ->assertOk()->assertJsonPath('email_verification_sent', true);
        $this->assertNull($user->fresh()->email_verified_at);
        Notification::assertSentTo($user->fresh(), VerifyEmail::class);
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $user = $this->client();
        $this->actingAs($user)->putJson('/api/auth/password', ['current_password' => 'wrong', 'password' => 'another-long-1', 'password_confirmation' => 'another-long-1'])
            ->assertJsonValidationErrors('current_password');
        $this->actingAs($user)->putJson('/api/auth/password', ['current_password' => 'correct-horse-1', 'password' => 'another-long-1', 'password_confirmation' => 'another-long-1'])
            ->assertOk();
        $this->assertTrue(Hash::check('another-long-1', $user->fresh()->password));
    }

    public function test_forgot_password_link_points_to_the_react_page_and_reset_works(): void
    {
        Notification::fake();
        $user = $this->client();
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();
        Notification::assertSentTo($user, ResetPassword::class, fn ($n) => str_contains($n->toMail($user)->actionUrl, '/account/reset-password?token='));

        $token = Password::createToken($user);
        $this->postJson('/api/auth/reset-password', ['token' => $token, 'email' => $user->email, 'password' => 'reset-long-pass', 'password_confirmation' => 'reset-long-pass'])
            ->assertOk();
        $this->assertTrue(Hash::check('reset-long-pass', $user->fresh()->password));
    }

    public function test_account_endpoints_need_a_signed_in_client(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
        $admin = $this->client();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->getJson('/api/auth/me')->assertForbidden();
    }

    public function test_session_tells_the_site_who_is_signed_in_without_errors(): void
    {
        $this->getJson('/api/auth/session')->assertOk()->assertJsonPath('user', null);
        $client = $this->client();
        $this->actingAs($client)->getJson('/api/auth/session')->assertOk()->assertJsonPath('user.email', $client->email);

        $agent = $this->client();
        $agent->forceFill(['role' => 'agent'])->save();
        $this->flushSession(); // a new visitor (one session per person)
        $this->actingAs($agent->fresh())->getJson('/api/auth/session')->assertOk()->assertJsonPath('user', null); // staff don't count
    }

    public function test_each_rate_limit_has_its_own_counter(): void
    {
        // 6 "forgot password" requests use up that limit only: resending the confirmation still works
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/api/auth/forgot-password', ['email' => "a{$i}@example.test"])->assertOk();
        }
        $this->postJson('/api/auth/forgot-password', ['email' => 'x@example.test'])->assertStatus(429);
        $this->postJson('/api/auth/email/resend', ['email' => 'x@example.test'])->assertOk();
        $this->getJson('/api/property-filters')->assertOk();
    }
}
