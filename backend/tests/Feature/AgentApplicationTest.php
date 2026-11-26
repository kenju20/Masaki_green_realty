<?php

namespace Tests\Feature;

use App\Models\AgentApplication;
use App\Models\User;
use App\Notifications\AgentApplicationUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** "Become an agent" API (B4, DEC-014, DEC-041). */
class AgentApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        Notification::fake();
        RateLimiter::clear('');
    }

    private function valid(array $over = []): array
    {
        return array_merge([
            'name' => 'Amina Juma',
            'email' => 'Amina@Example.test',
            'phone' => '+255 712 345 678',
            'bio' => 'Five years selling homes in Mbezi.',
            'areas' => 'Mbezi Beach, Masaki',
            'specialty' => 'Residential sales',
            'accept_terms' => '1',
        ], $over);
    }

    private function sentTo(string $email, string $event): void
    {
        Notification::assertSentTo(new AnonymousNotifiable, AgentApplicationUpdate::class,
            fn ($n, $ch, $notifiable) => $notifiable->routes['mail'] === $email && $n->event === $event);
    }

    public function test_an_application_is_stored_with_its_photo_and_confirmed_by_email(): void
    {
        $this->post('/api/agent-applications', $this->valid(['photo' => UploadedFile::fake()->image('me.jpg', 600, 600)]))
            ->assertCreated()->assertJsonStructure(['message']);

        $a = AgentApplication::sole();
        $this->assertSame('submitted', $a->status);
        $this->assertSame('amina@example.test', $a->email);
        $this->assertNotNull($a->agreed_terms_at);
        Storage::disk('uploads')->assertExists($a->photo_path);
        $this->assertStringStartsWith('agents/applications/', $a->photo_path);
        $this->sentTo('amina@example.test', 'submitted');
        $this->assertDatabaseHas('activity_log', ['action' => 'agent_application.submitted', 'subject_id' => $a->id]);
    }

    public function test_required_details_and_terms_are_checked(): void
    {
        $this->postJson('/api/agent-applications', [])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'phone', 'accept_terms']);
        $this->postJson('/api/agent-applications', $this->valid(['phone' => 'call me', 'email' => 'nope']))
            ->assertJsonValidationErrors(['phone', 'email']);
        $this->assertDatabaseCount('agent_applications', 0);
    }

    public function test_photos_must_be_images_of_the_allowed_types_and_size(): void
    {
        $this->postJson('/api/agent-applications', $this->valid(['photo' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf')]))
            ->assertJsonValidationErrors('photo');
        $this->postJson('/api/agent-applications', $this->valid(['photo' => UploadedFile::fake()->image('big.jpg')->size(6000)]))
            ->assertJsonValidationErrors('photo');
        $this->postJson('/api/agent-applications', $this->valid(['photo' => UploadedFile::fake()->image('ok.webp')]))->assertCreated();
    }

    public function test_existing_accounts_and_open_applications_cannot_apply_again(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);
        $this->postJson('/api/agent-applications', $this->valid(['email' => 'taken@example.test']))->assertJsonValidationErrors('email');

        $this->postJson('/api/agent-applications', $this->valid())->assertCreated();
        $this->postJson('/api/agent-applications', $this->valid(['email' => 'AMINA@example.test']))->assertJsonValidationErrors('email');

        AgentApplication::sole()->forceFill(['status' => 'rejected'])->save();
        $this->postJson('/api/agent-applications', $this->valid())->assertCreated(); // rejected applicants may apply again
    }

    public function test_status_and_review_fields_cannot_be_set_by_the_applicant(): void
    {
        $this->postJson('/api/agent-applications', $this->valid(['status' => 'approved', 'user_id' => 1, 'reviewed_by' => 1]))->assertCreated();
        $a = AgentApplication::sole();
        $this->assertSame('submitted', $a->status);
        $this->assertNull($a->user_id);
        $this->assertNull($a->reviewed_by);
    }

    public function test_applications_are_rate_limited(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->postJson('/api/agent-applications', $this->valid(['email' => "a$i@example.test"]))->assertCreated();
        }
        $this->postJson('/api/agent-applications', $this->valid(['email' => 'a6@example.test']))->assertStatus(429);
    }

    private function needingInfo(): AgentApplication
    {
        $this->postJson('/api/agent-applications', $this->valid(['photo' => UploadedFile::fake()->image('old.jpg')]))->assertCreated();
        $a = AgentApplication::sole();
        $a->forceFill(['status' => 'more_info_needed', 'admin_note' => 'Please add your areas in detail.'])->save();

        return $a->fresh();
    }

    private function linkQuery(AgentApplication $a): array
    {
        parse_str(parse_url($a->updateLink(), PHP_URL_QUERY), $q);

        return $q;
    }

    public function test_the_private_link_shows_and_updates_the_application_once(): void
    {
        $a = $this->needingInfo();
        $q = $this->linkQuery($a);
        $this->assertStringContainsString('/become-an-agent/update/'.$a->id.'?', $a->updateLink());

        $this->getJson('/api/agent-applications/'.$a->id.'?'.http_build_query($q))
            ->assertOk()->assertJsonPath('application.email', 'amina@example.test')
            ->assertJsonPath('application.admin_note', 'Please add your areas in detail.');

        $old = $a->photo_path;
        $this->travel(2)->seconds();
        $this->post('/api/agent-applications/'.$a->id.'?'.http_build_query($q), [
            'name' => 'Amina Juma', 'phone' => '+255 712 345 678', 'areas' => 'Mbezi Beach, Masaki, Oyster Bay',
            'photo' => UploadedFile::fake()->image('new.jpg'),
        ])->assertOk();

        $a->refresh();
        $this->assertSame('submitted', $a->status);
        $this->assertSame('Mbezi Beach, Masaki, Oyster Bay', $a->areas);
        Storage::disk('uploads')->assertMissing($old);
        Storage::disk('uploads')->assertExists($a->photo_path);
        $this->assertDatabaseHas('activity_log', ['action' => 'agent_application.updated', 'subject_id' => $a->id]);

        // The same link no longer works
        $this->getJson('/api/agent-applications/'.$a->id.'?'.http_build_query($q))->assertForbidden();
    }

    public function test_the_link_is_refused_when_tampered_expired_or_not_waiting_for_info(): void
    {
        $a = $this->needingInfo();
        $q = $this->linkQuery($a);

        $this->getJson('/api/agent-applications/'.$a->id.'?'.http_build_query(['signature' => 'x'] + $q))->assertForbidden();
        $this->getJson('/api/agent-applications/'.$a->id.'?'.http_build_query(['expires' => $q['expires'] + 60] + $q))->assertForbidden();
        $this->getJson('/api/agent-applications/'.$a->id)->assertForbidden();

        $this->travel(AgentApplication::UPDATE_LINK_DAYS + 1)->days();
        $this->getJson('/api/agent-applications/'.$a->id.'?'.http_build_query($q))->assertForbidden();
        $this->travelBack();

        $a->forceFill(['status' => 'under_review'])->saveQuietly();
        $this->getJson('/api/agent-applications/'.$a->id.'?'.http_build_query($q))->assertForbidden();
    }
}
