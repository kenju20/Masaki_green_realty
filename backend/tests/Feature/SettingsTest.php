<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Notifications\EnquiryReceived;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Site settings and Clear cache (B13c; DEC-028, DEC-113). */
class SettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingSeeder::class);
        Cache::forget(Setting::CACHE_KEY);
        Setting::applyToConfig();
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'status' => 'active'])->save();

        return $u;
    }

    private function form(array $over = []): array
    {
        return array_merge([
            'site_name' => 'Masaki Green Realty', 'legal_name' => 'Masaki Green Realty Limited', 'tagline' => 'Buy. Sell. Invest.',
            'phone' => '+255 657 633 698', 'whatsapp_number' => '255657633698', 'public_email' => 'info@masakigreenrealty.co.tz',
            'legal_email' => 'legal@masakigreenrealty.co.tz', 'address' => '190 Kimweri Road, Masaki, Dar es Salaam, Tanzania',
            'social' => ['facebook' => '', 'instagram' => '', 'x' => '', 'linkedin' => ''],
        ], $over);
    }

    public function test_only_the_super_admin_manages_settings(): void
    {
        foreach (['admin', 'agent', 'client'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/settings')->assertForbidden();
            $this->put('/admin/settings', $this->form())->assertForbidden();
            $this->post('/admin/settings/clear-cache')->assertForbidden();
            $this->flushSession();
        }
        $this->actingAs($this->user('super_admin'))->get('/admin/settings')->assertOk()->assertSee('+255 657 633 698')->assertSee('Clear cache');
    }

    public function test_changes_reach_the_api_and_the_emails(): void
    {
        $super = $this->user('super_admin');
        $this->actingAs($super)->put('/admin/settings', $this->form([
            'phone' => '+255 700 111 222', 'address' => '12 New Street, Masaki, Dar es Salaam, Tanzania',
            'social' => ['facebook' => 'https://www.facebook.com/masakigreenrealty', 'instagram' => '', 'x' => '', 'linkedin' => ''],
        ]))->assertRedirect()->assertSessionHas('status');

        $this->getJson('/api/settings')->assertOk()
            ->assertJsonPath('company.phone', '+255 700 111 222')->assertJsonPath('company.phone_href', 'tel:+255700111222')
            ->assertJsonPath('company.social', ['facebook' => 'https://www.facebook.com/masakigreenrealty']); // only networks with a link

        $e = new \App\Models\Enquiry(['name' => 'Neema', 'email' => 'n@example.test', 'message' => 'Hello there, more details.', 'source' => 'contact_form', 'type_label' => 'General enquiry']);
        $html = (string) (new EnquiryReceived($e))->toMail(new AnonymousNotifiable)->render();
        $this->assertStringContainsString('+255 700 111 222', $html);
        $this->assertStringContainsString('12 New Street, Masaki', $html); // email footer
        $this->assertStringNotContainsString('190 Kimweri Road', $html);

        $log = DB::table('activity_log')->where('action', 'settings.updated')->sole();
        $this->assertStringContainsString('+255 657 633 698', $log->details); // old value kept in the log
        $this->assertStringContainsString('+255 700 111 222', $log->details);
    }

    public function test_api_shows_public_details_only(): void
    {
        $json = $this->getJson('/api/settings')->assertOk()->json('company');
        $this->assertSame(['name', 'legal_name', 'tagline', 'phone', 'phone_href', 'whatsapp_number', 'email', 'legal_email', 'address', 'social'], array_keys($json));
        $this->assertSame([], $json['social']);
        $this->assertStringNotContainsString('admin@', json_encode($json));
    }

    public function test_validation(): void
    {
        $this->actingAs($this->user('super_admin'));
        $this->put('/admin/settings', $this->form(['whatsapp_number' => '+255 657 633 698']))->assertSessionHasErrors('whatsapp_number');
        $this->put('/admin/settings', $this->form(['phone' => 'call us']))->assertSessionHasErrors('phone');
        $this->put('/admin/settings', $this->form(['public_email' => 'not-an-email', 'site_name' => '']))->assertSessionHasErrors(['public_email', 'site_name']);
        $this->put('/admin/settings', $this->form(['social' => ['facebook' => 'http://facebook.com/x', 'instagram' => 'javascript:alert(1)', 'x' => '', 'linkedin' => '']]))
            ->assertSessionHasErrors(['social.facebook', 'social.instagram']);
        $this->assertSame('255657633698', Setting::values()['whatsapp_number']);
        $this->put('/admin/settings', $this->form())->assertSessionHas('status', 'Nothing changed.');
        $this->assertSame(0, DB::table('activity_log')->where('action', 'settings.updated')->count());
    }

    public function test_falls_back_to_built_in_values_without_settings(): void
    {
        DB::table('settings')->delete();
        Cache::forget(Setting::CACHE_KEY);
        config(['company.phone' => '+255 657 633 698']);
        Setting::applyToConfig();
        $this->getJson('/api/settings')->assertJsonPath('company.phone', '+255 657 633 698');
    }

    public function test_clear_cache(): void
    {
        Cache::put(Setting::CACHE_KEY, ['stale' => true]);
        $this->actingAs($this->user('super_admin'))->post('/admin/settings/clear-cache')->assertRedirect()->assertSessionHas('status', 'Cache cleared.');
        $this->assertFalse(Cache::has(Setting::CACHE_KEY));
        $this->assertSame(1, DB::table('activity_log')->where('action', 'settings.cache_cleared')->count());
    }
}
