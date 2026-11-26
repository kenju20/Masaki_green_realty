<?php

namespace Tests\Feature;

use App\Models\AgentApplication;
use App\Models\AgentProfile;
use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;
use App\Notifications\StaffInvite;
use App\Support\ActivityLog;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Admin and agent home pages, staff accounts, activity log, My profile (B15, DEC-117). */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('uploads');
        $this->seed([CategorySeeder::class, LocationSeeder::class, PriceDisplayOptionSeeder::class]);
    }

    private function user(string $role, string $status = 'active', array $attrs = []): User
    {
        $u = User::factory()->create($attrs);
        $u->forceFill(['role' => $role, 'status' => $status])->save();

        return $u;
    }

    private function agent(string $name = 'Amina Agent'): User
    {
        $a = $this->user('agent', 'active', ['name' => $name]);
        $p = new AgentProfile(['display_name' => $name, 'phone' => '+255 700 111 222']);
        $p->slug = AgentProfile::uniqueSlug($name);
        $a->agentProfile()->save($p);

        return $a;
    }

    private function listing(?User $agent, string $publication = 'published', array $extra = []): Property
    {
        $p = Property::createWith([
            'category_id' => Category::where('slug', 'residential')->value('id'),
            'location_id' => Location::where('area', 'Masaki')->value('id'),
            'transaction' => 'sale', 'price' => 1000, 'currency' => 'USD',
            'price_display_option_id' => PriceDisplayOption::where('code', 'fixed')->value('id'),
            'bedrooms' => 3, 'bathrooms' => 2, 'availability' => 'available',
        ], ['title' => 'House '.Str::random(5), 'highlights' => []], [], $agent, $agent ?? $this->user('admin'), $publication);
        $p->forceFill($extra)->save();

        return $p;
    }

    private function lead(array $attrs = []): Enquiry
    {
        $e = new Enquiry(['name' => 'Visitor', 'email' => 'visitor@example.test', 'phone' => '+255 700 000 000', 'message' => 'Hello there, more details please.', 'source' => 'contact_form', 'type_label' => 'General enquiry']);
        $e->forceFill(array_merge(['route' => 'general', 'status' => 'new', 'consent_at' => now()], $attrs))->save();

        return $e;
    }

    // ---- Home pages ----

    public function test_the_admin_home_shows_what_is_waiting_with_links(): void
    {
        $this->listing(null, 'pending_review');
        $this->listing(null, 'pending_review');
        $this->lead();
        $this->lead(['status' => 'pending_follow_up']);
        (new AgentApplication(['name' => 'New Applicant', 'email' => 'n@example.test', 'phone' => '+255 711 000 000', 'agreed_terms_at' => now()]))->forceFill(['status' => 'submitted'])->save();
        ActivityLog::record($this->user('admin', 'active', ['name' => 'Asha Admin']), 'property.approved', Property::first());

        $res = $this->actingAs($this->user('admin'))->get('/admin')->assertOk();
        $res->assertSee('Listings waiting for approval')->assertSee(route('admin.listings.index', ['status' => 'pending_review']), false)
            ->assertSee('Agent applications to review')->assertSee('New enquiries')->assertSee('Enquiries due for follow-up')
            ->assertSee('Asha Admin')->assertSee('Listing approved')
            ->assertDontSee('Site health')->assertDontSee('Disk space')->assertDontSee('Full activity log');
        $this->assertStringContainsString('<strong>2</strong><span>Listings waiting for approval</span>', $res->getContent());
        $this->assertStringContainsString('<strong>1</strong><span>Agent applications to review</span>', $res->getContent());
    }

    public function test_admins_see_only_listing_and_content_work_on_the_home_page(): void
    {
        $super = $this->user('super_admin', 'active', ['name' => 'Sam Super']);
        ActivityLog::record($super, 'settings.updated', null, ['phone']);
        ActivityLog::record($super, 'staff.login', null, ['area' => 'admin']);
        ActivityLog::record($super, 'insight.created', null, ['title' => 'A guide']);

        $this->actingAs($this->user('admin'))->get('/admin')->assertOk()
            ->assertSee('Article created')->assertDontSee('Settings changed')->assertDontSee('Signed in');
    }

    public function test_the_super_admin_home_adds_site_health_and_disk_space(): void
    {
        DB::table('failed_jobs')->insert(['uuid' => (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()]);

        $this->actingAs($this->user('super_admin'))->get('/admin')->assertOk()
            ->assertSee('Site health')->assertSee('No rate yet')->assertSee('Cron job not set up yet')
            ->assertSee('1 email failed to send')->assertSee('Disk space used by uploads')->assertSee('Full activity log');
    }

    public function test_the_agent_home_shows_only_their_own_numbers_and_comments(): void
    {
        $me = $this->agent();
        $other = $this->agent('Other Agent');
        $this->listing($me, 'published');
        $this->listing($me, 'pending_review');
        $back = $this->listing($me, 'draft', ['review_comment' => 'Please add more photos of the kitchen.']);
        $this->listing($other, 'published');
        $this->listing($other, 'published');
        $this->lead(['agent_id' => $me->id, 'name' => 'Lead For Me']);
        $this->lead(['agent_id' => $other->id, 'name' => 'Lead For Other']);

        $html = $this->actingAs($me)->get('/agent')->assertOk()
            ->assertSee('Please add more photos of the kitchen.')->assertSee(route('agent.listings.edit', $back), false)
            ->assertSee('Lead For Me')->assertDontSee('Lead For Other')->getContent();
        $this->assertStringContainsString('<strong>1</strong><span>Published</span>', $html);
        $this->assertStringContainsString('<strong>1</strong><span>Pending review</span>', $html);
        $this->assertStringContainsString('<strong>1</strong><span>New leads</span>', $html);
    }

    public function test_each_area_is_only_open_to_its_own_roles(): void
    {
        $this->actingAs($this->agent())->get('/admin')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/agent')->assertForbidden();
        $this->actingAs($this->user('client'))->get('/admin')->assertForbidden();
        auth()->logout();
        $this->get('/admin')->assertRedirect();
    }

    // ---- Staff accounts (Super admin) ----

    public function test_only_the_super_admin_manages_staff_and_sees_the_activity_log(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/users')->assertForbidden();
        $this->actingAs($admin)->get('/admin/activity')->assertForbidden();
        $this->actingAs($admin)->post('/admin/users', ['name' => 'X', 'email' => 'x@example.test', 'role' => 'admin'])->assertForbidden();
        $this->actingAs($admin)->get('/admin')->assertDontSee('/admin/users"', false);

        $super = $this->user('super_admin');
        $agent = $this->agent();
        $this->actingAs($super)->get('/admin/users')->assertOk()->assertSee($admin->email)->assertDontSee($agent->email);
        $this->actingAs($super)->get('/admin')->assertSee('/admin/users"', false)->assertSee('/admin/activity"', false);
    }

    public function test_a_new_staff_member_is_invited_by_email_and_sets_their_own_password(): void
    {
        $super = $this->user('super_admin');
        $this->actingAs($super)->post('/admin/users', ['name' => 'Neema Admin', 'email' => 'Neema@Example.test', 'role' => 'admin'])
            ->assertRedirect()->assertSessionHas('status');

        $neema = User::where('email', 'neema@example.test')->sole();
        $this->assertSame(['admin', 'active', null], [$neema->role, $neema->status, $neema->password]);
        $link = null;
        Notification::assertSentTo($neema, StaffInvite::class, function (StaffInvite $n) use (&$link) {
            $link = $n->link;

            return $n->role === 'admin';
        });
        $this->assertDatabaseHas('activity_log', ['action' => 'user.invited', 'subject_id' => $neema->id, 'user_id' => $super->id]);

        // the link sets the password, then she can sign in
        auth()->logout();
        parse_str(parse_url($link, PHP_URL_QUERY), $q);
        $token = basename(parse_url($link, PHP_URL_PATH));
        $this->post('/reset-password', ['token' => $token, 'email' => $q['email'], 'password' => 'a-new-password-1', 'password_confirmation' => 'a-new-password-1'])
            ->assertRedirect(route('admin.login'));
        $this->post('/admin/login', ['email' => 'neema@example.test', 'password' => 'a-new-password-1'])->assertRedirect(route('admin.dashboard'));

        // same email again is refused; invitation can't be resent once a password is set
        $this->flushSession();
        $this->actingAs($super)->post('/admin/users', ['name' => 'Again', 'email' => 'neema@example.test', 'role' => 'admin'])->assertSessionHasErrors('email');
        $this->actingAs($super)->post("/admin/users/{$neema->id}/resend")->assertSessionHasErrors('user');
    }

    public function test_the_invitation_can_be_sent_again_while_no_password_is_set(): void
    {
        $super = $this->user('super_admin');
        $pending = $this->user('admin', 'active', ['password' => null]);
        $this->actingAs($super)->post("/admin/users/{$pending->id}/resend")->assertSessionHas('status');
        Notification::assertSentTo($pending, StaffInvite::class);
    }

    public function test_roles_can_be_changed_but_never_your_own_or_the_last_super_admin(): void
    {
        $super = $this->user('super_admin');
        $admin = $this->user('admin');

        $this->actingAs($super)->post("/admin/users/{$admin->id}/role", ['role' => 'super_admin'])->assertSessionHas('status');
        $this->assertSame('super_admin', $admin->fresh()->role);
        $this->actingAs($super)->post("/admin/users/{$admin->id}/role", ['role' => 'admin']);
        $this->assertSame('admin', $admin->fresh()->role);

        // not yourself
        $this->actingAs($super)->post("/admin/users/{$super->id}/role", ['role' => 'admin'])->assertSessionHasErrors('user');
        $this->actingAs($super)->post("/admin/users/{$super->id}/suspend")->assertSessionHasErrors('user');
        $this->assertSame(['super_admin', 'active'], [$super->fresh()->role, $super->fresh()->status]);

        // only staff roles; agents and clients can't be changed here
        $this->actingAs($super)->post("/admin/users/{$admin->id}/role", ['role' => 'agent'])->assertSessionHasErrors('role');
        $this->actingAs($super)->post("/admin/users/{$this->agent()->id}/role", ['role' => 'admin'])->assertNotFound();
        $this->actingAs($super)->post("/admin/users/{$this->user('client')->id}/suspend")->assertNotFound();
    }

    public function test_at_least_one_active_super_admin_always_remains(): void
    {
        $super = $this->user('super_admin');
        $other = $this->user('super_admin', 'suspended');
        // the only active one is yourself, so it can't be demoted; a suspended Super admin can be demoted
        $this->actingAs($super)->post("/admin/users/{$other->id}/role", ['role' => 'admin'])->assertSessionHas('status');
        $this->assertSame('admin', $other->fresh()->role);

        $second = $this->user('super_admin');
        $this->actingAs($super)->post("/admin/users/{$second->id}/suspend")->assertSessionHas('status');
        $this->assertSame('suspended', $second->fresh()->status);
    }

    public function test_a_suspended_staff_member_is_signed_out_and_cannot_sign_in(): void
    {
        $super = $this->user('super_admin');
        $admin = $this->user('admin', 'active', ['password' => Hash::make('the-password-1')]);
        $oldToken = $admin->remember_token;

        $this->actingAs($super)->post("/admin/users/{$admin->id}/suspend")->assertSessionHas('status');
        $this->assertNotSame($oldToken, $admin->fresh()->remember_token);
        // still signed in somewhere: the next click signs them out
        $this->actingAs($admin->fresh())->get('/admin/listings')->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->assertGuest();

        auth()->logout();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'the-password-1'])->assertSessionHasErrors('email');

        $this->flushSession();
        $this->actingAs($super)->post("/admin/users/{$admin->id}/reactivate");
        auth()->logout();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'the-password-1'])->assertRedirect(route('admin.dashboard'));
    }

    // ---- Activity log ----

    public function test_the_activity_log_lists_and_filters_entries_in_plain_english(): void
    {
        $super = $this->user('super_admin', 'active', ['name' => 'Sam Super']);
        $admin = $this->user('admin', 'active', ['name' => 'Asha Admin']);
        $listing = $this->listing(null, 'published');
        ActivityLog::record($admin, 'property.approved', $listing);
        ActivityLog::record($super, 'settings.updated', null, ['phone']);
        DB::table('activity_log')->insert(['user_id' => $admin->id, 'action' => 'staff.login', 'created_at' => now()->subDays(10)]);

        $this->actingAs($super)->get('/admin/activity')->assertOk()
            ->assertSee('Listing approved')->assertSee($listing->reference)->assertSee(route('admin.listings.edit', $listing), false)
            ->assertSee('Settings changed')->assertSee('Signed in');
        $this->actingAs($super)->get('/admin/activity?user='.$admin->id)->assertSee('Listing approved')->assertDontSee('Settings changed');
        $this->actingAs($super)->get('/admin/activity?group=settings')->assertSee('Settings changed')->assertDontSee('Listing approved');
        $this->actingAs($super)->get('/admin/activity?from='.now()->subDays(2)->toDateString())->assertSee('Listing approved')->assertDontSee('Signed in');
        $this->actingAs($super)->get('/admin/activity?to='.now()->subDays(5)->toDateString())->assertSee('Signed in')->assertDontSee('Listing approved');
        $this->actingAs($super)->get('/admin/activity?group=nonsense')->assertSessionHasErrors('group');
    }

    // ---- My profile ----

    public function test_staff_change_their_password_with_the_current_one(): void
    {
        foreach (['admin' => $this->user('admin', 'active', ['password' => Hash::make('old-password-1')]), 'agent' => $this->agent()] as $area => $u) {
            $u->forceFill(['password' => Hash::make('old-password-1')])->save();
            $oldHash = auth()->guard('web')->hashPasswordForCookie($u->password);

            $this->actingAs($u)->get("/{$area}/profile")->assertOk()->assertSee('Change password');
            $this->actingAs($u)->put("/{$area}/profile/password", ['current_password' => 'wrong-one-12', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
                ->assertSessionHasErrors('current_password');
            $this->actingAs($u)->put("/{$area}/profile/password", ['current_password' => 'old-password-1', 'password' => 'short', 'password_confirmation' => 'short'])
                ->assertSessionHasErrors('password');
            $this->actingAs($u)->put("/{$area}/profile/password", ['current_password' => 'old-password-1', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])
                ->assertSessionHas('status');
            $this->assertTrue(Hash::check('brand-new-pass', $u->fresh()->password));
            $this->actingAs($u->fresh())->get("/{$area}")->assertOk(); // this device stays signed in
            // another device still holding the old password is signed out
            $this->actingAs($u->fresh())->withSession(['password_hash_web' => $oldHash])->get("/{$area}")->assertRedirect();
            $this->assertGuest();
            $this->assertDatabaseHas('activity_log', ['action' => 'password.changed', 'user_id' => $u->id]);
        }
    }

    public function test_agents_edit_their_own_details_and_they_show_on_the_website_straight_away(): void
    {
        $agent = $this->agent();
        $slug = $agent->agentProfile->slug;
        $this->actingAs($agent)->get('/agent/profile')->assertOk()->assertSee('Your details on the website');

        $this->actingAs($agent)->put('/agent/profile/details', [
            'display_name' => 'Amina J. Agent', 'phone' => '+255 711 222 333', 'bio' => 'Ten years in Dar es Salaam.',
            'areas' => 'Masaki, Oyster Bay', 'specialty' => 'Rentals', 'photo' => UploadedFile::fake()->image('me.jpg', 900, 900),
        ])->assertSessionHas('status');

        $p = $agent->fresh()->agentProfile;
        $this->assertSame(['Amina J. Agent', '+255 711 222 333', 'Masaki, Oyster Bay', $slug], [$p->display_name, $p->phone, $p->areas, $p->slug]);
        $this->assertNotNull($p->photo_path);
        Storage::disk('uploads')->assertExists($p->photo_path);
        $this->getJson("/api/agents/{$slug}")->assertOk()->assertJsonPath('agent.name', 'Amina J. Agent')->assertJsonPath('agent.bio', 'Ten years in Dar es Salaam.');
        $this->assertDatabaseHas('activity_log', ['action' => 'profile.updated', 'user_id' => $agent->id]);

        // a new photo replaces the old one (deleted), and invalid input is refused
        $old = $p->photo_path;
        $this->actingAs($agent)->put('/agent/profile/details', ['display_name' => 'Amina J. Agent', 'phone' => '+255 711 222 333', 'photo' => UploadedFile::fake()->image('new.jpg', 900, 900)]);
        Storage::disk('uploads')->assertMissing($old);
        $this->actingAs($agent)->put('/agent/profile/details', ['display_name' => '', 'phone' => 'call me'])->assertSessionHasErrors(['display_name', 'phone']);
        $this->actingAs($agent)->put('/agent/profile/details', ['display_name' => 'A', 'phone' => '+255 711 222 333', 'photo' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo');

        // admins have no "details" form of their own
        $this->actingAs($this->user('admin'))->put('/agent/profile/details', ['display_name' => 'X', 'phone' => '+255 711 222 333'])->assertForbidden();
    }

    public function test_the_photo_from_the_agent_application_is_kept_when_the_agent_changes_it(): void
    {
        $agent = $this->agent();
        Storage::disk('uploads')->put('agents/applications/amina.webp', 'x');
        $agent->agentProfile->forceFill(['photo_path' => 'agents/applications/amina.webp'])->save();
        (new AgentApplication(['name' => 'Amina Agent', 'email' => $agent->email, 'phone' => '+255 700 111 222', 'photo_path' => 'agents/applications/amina.webp', 'agreed_terms_at' => now()]))
            ->forceFill(['status' => 'approved'])->save();

        $this->actingAs($agent)->put('/agent/profile/details', ['display_name' => 'Amina Agent', 'phone' => '+255 700 111 222', 'remove_photo' => '1'])->assertSessionHas('status');
        $this->assertNull($agent->fresh()->agentProfile->photo_path);
        Storage::disk('uploads')->assertExists('agents/applications/amina.webp');
    }

    public function test_admins_can_edit_any_agents_details(): void
    {
        $agent = $this->agent();
        $admin = $this->user('admin');
        $this->actingAs($admin)->get(route('admin.agents.show', $agent))->assertOk()->assertSee('Edit details');
        $this->actingAs($admin)->put(route('admin.agents.details', $agent), ['display_name' => 'Fixed Name', 'phone' => '+255 711 999 000', 'specialty' => 'Land'])
            ->assertSessionHas('status');
        $this->assertSame('Fixed Name', $agent->fresh()->agentProfile->display_name);
        $this->assertDatabaseHas('activity_log', ['action' => 'agent.details_updated', 'user_id' => $admin->id, 'subject_id' => $agent->id]);
        $this->actingAs($admin)->put(route('admin.agents.details', $admin), ['display_name' => 'X', 'phone' => '+255 711 999 000'])->assertNotFound();
        $this->actingAs($agent)->put(route('admin.agents.details', $agent), ['display_name' => 'X', 'phone' => '+255 711 999 000'])->assertForbidden();
    }
}
