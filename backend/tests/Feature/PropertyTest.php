<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\AmenitySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Listings and approval (B5; DEC-023, DEC-047, DEC-089 to DEC-092). */
class PropertyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, AmenitySeeder::class, PriceDisplayOptionSeeder::class]);
    }

    private function user(string $role, string $status = 'active'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'status' => $status])->save();

        return $u;
    }

    private function cat(string $slug): int { return Category::where('slug', $slug)->value('id'); }
    private function loc(string $area): int { return Location::where('area', $area)->value('id'); }
    private function opt(string $code): int { return PriceDisplayOption::where('code', $code)->value('id'); }

    private function form(array $over = []): array
    {
        return array_merge([
            'title' => '5-Bedroom All En-Suite House',
            'category_id' => $this->cat('residential'),
            'location_id' => $this->loc('Mbezi Beach'),
            'transaction' => 'sale',
            'price_display_option_id' => $this->opt('negotiable'),
            'price' => '650000000',
            'currency' => 'TZS',
            'bedrooms' => '5',
            'bathrooms' => '5',
            'size_m2' => '420',
            'land_m2' => '1200',
            'floors' => '2 storeys',
            'availability' => 'available',
            'short_description' => 'Spacious family home.',
            'description' => 'A five-bedroom house in Mbezi Beach.',
            'highlights' => "All en-suite\n\nLarge garden\n",
            'amenities' => [Amenity::orderBy('id')->value('id')],
        ], $over);
    }

    private function agentListing(User $agent, string $publication = 'draft', array $over = []): Property
    {
        $this->actingAs($agent)->post('/agent/listings', $this->form($over) + ['action' => 'save'])->assertRedirect();
        $p = Property::latest('id')->first();
        $p->forceFill(['publication' => $publication] + ($publication === 'published' ? ['published_at' => now()] : []))->save();

        return $p->fresh(['translations', 'amenities']);
    }

    // ---- Creating, references and addresses ----

    public function test_an_agent_creates_a_draft_with_reference_address_text_and_amenities(): void
    {
        $agent = $this->user('agent');
        $this->actingAs($agent)->post('/agent/listings', $this->form() + ['action' => 'save'])->assertRedirect();

        $p = Property::sole();
        $this->assertSame('MGR-0009', $p->reference); // 1–8 kept for the real listings (DEC-091)
        $this->assertSame('5-bedroom-all-en-suite-house-mbezi-beach-mgr-0009', $p->slug); // DEC-089
        $this->assertSame('draft', $p->publication);
        $this->assertSame($agent->id, $p->agent_id);
        $this->assertSame($agent->id, $p->created_by);
        $this->assertSame(['All en-suite', 'Large garden'], $p->text()->highlights);
        $this->assertCount(1, $p->amenities);
        $this->assertFalse($p->featured);
        $this->assertDatabaseHas('activity_log', ['action' => 'property.created', 'subject_id' => $p->id, 'user_id' => $agent->id]);
    }

    public function test_references_continue_and_never_reuse_a_deleted_number(): void
    {
        $agent = $this->user('agent');
        $a = $this->agentListing($agent);
        $b = $this->agentListing($agent);
        $this->assertSame(['MGR-0009', 'MGR-0010'], [$a->reference, $b->reference]);
        $b->delete();
        $this->assertSame('MGR-0011', $this->agentListing($agent)->reference);
    }

    public function test_the_address_follows_the_title_until_first_published_then_stays_fixed(): void
    {
        $agent = $this->user('agent');
        $p = $this->agentListing($agent);
        $this->put("/agent/listings/{$p->id}", $this->form(['title' => 'Family Villa', 'location_id' => $this->loc('Masaki')]))->assertRedirect();
        $this->assertSame('family-villa-masaki-mgr-0009', $p->fresh()->slug);

        $this->post("/agent/listings/{$p->id}/submit");
        $this->actingAs($this->user('admin'))->post("/admin/listings/{$p->id}/approve")->assertRedirect();
        $this->actingAs($this->user('admin'))->put("/admin/listings/{$p->id}", $this->form(['title' => 'Renamed Villa']))->assertRedirect();
        $this->assertSame('family-villa-masaki-mgr-0009', $p->fresh()->slug);
    }

    // ---- Category-aware rules (DEC-092) ----

    public function test_land_refuses_rooms_building_size_and_floors_and_needs_land_size(): void
    {
        $this->actingAs($this->user('agent'));
        $this->post('/agent/listings', $this->form(['category_id' => $this->cat('land')]))
            ->assertSessionHasErrors(['bedrooms', 'bathrooms', 'size_m2', 'floors']);
        $this->post('/agent/listings', $this->form(['category_id' => $this->cat('land'), 'bedrooms' => '', 'bathrooms' => '', 'size_m2' => '', 'floors' => '', 'land_m2' => '']))
            ->assertSessionHasErrors(['land_m2']);
        $this->post('/agent/listings', $this->form(['category_id' => $this->cat('land'), 'bedrooms' => '', 'bathrooms' => '', 'size_m2' => '', 'floors' => '', 'land_m2' => '5000']))
            ->assertSessionHasNoErrors();
        $p = Property::sole();
        $this->assertNull($p->bedrooms);
        $this->assertSame('5000.00', $p->land_m2);
    }

    public function test_commercial_types_refuse_bedrooms_but_allow_bathrooms(): void
    {
        $this->actingAs($this->user('agent'));
        foreach (['commercial', 'offices', 'retail', 'industrial'] as $slug) {
            $this->post('/agent/listings', $this->form(['category_id' => $this->cat($slug)]))->assertSessionHasErrors('bedrooms');
            $this->post('/agent/listings', $this->form(['category_id' => $this->cat($slug), 'bedrooms' => '']))->assertSessionHasNoErrors();
        }
        $this->assertSame(4, Property::whereNull('bedrooms')->whereNotNull('bathrooms')->count());
    }

    public function test_rentals_need_a_term_and_the_price_is_needed_unless_on_request(): void
    {
        $this->actingAs($this->user('agent'));
        $this->post('/agent/listings', $this->form(['transaction' => 'rent']))->assertSessionHasErrors('rent_term');
        $this->post('/agent/listings', $this->form(['price' => '']))->assertSessionHasErrors('price');
        $this->post('/agent/listings', $this->form(['price' => '', 'price_display_option_id' => $this->opt('on_request')]))->assertSessionHasNoErrors();
        $this->post('/agent/listings', $this->form(['transaction' => 'rent', 'rent_term' => 'month', 'currency' => 'USD', 'price' => '2000']))->assertSessionHasNoErrors();
        $this->post('/agent/listings', $this->form(['transaction' => 'sale', 'rent_term' => 'year']))->assertSessionHasNoErrors();
        $this->assertNull(Property::latest('id')->first()->rent_term); // ignored on a sale
        $this->post('/agent/listings', $this->form(['currency' => 'EUR']))->assertSessionHasErrors('currency');
    }

    public function test_switched_off_lists_cannot_be_chosen_but_a_listing_keeps_its_current_one(): void
    {
        $agent = $this->user('agent');
        $p = $this->agentListing($agent);
        Location::whereKey($this->loc('Mbezi Beach'))->update(['is_active' => false]);
        $this->put("/agent/listings/{$p->id}", $this->form())->assertSessionHasNoErrors();
        $this->post('/agent/listings', $this->form())->assertSessionHasErrors('location_id');
    }

    // ---- Agents: own listings, approval flow, live edits (DEC-090) ----

    public function test_agents_only_see_and_change_their_own_listings(): void
    {
        $mine = $this->agentListing($this->user('agent'));
        $other = $this->user('agent');
        $this->flushSession(); // drop the "Draft saved" message from the other agent's request
        $this->actingAs($other)->get('/agent/listings')->assertOk()->assertDontSee($mine->reference);
        $this->get("/agent/listings/{$mine->id}/edit")->assertNotFound();
        $this->put("/agent/listings/{$mine->id}", $this->form())->assertNotFound();
        $this->post("/agent/listings/{$mine->id}/submit")->assertNotFound();
        $this->post("/agent/listings/{$mine->id}/availability", ['availability' => 'sold'])->assertNotFound();
    }

    public function test_agents_cannot_set_status_featured_seo_or_owner(): void
    {
        $agent = $this->user('agent');
        $other = $this->user('agent');
        $this->actingAs($agent)->post('/agent/listings', $this->form([
            'publication' => 'published', 'featured' => '1', 'meta_title' => 'X', 'agent_id' => $other->id, 'reference' => 'MGR-0001', 'slug' => 'hack',
        ]) + ['action' => 'save']);
        $p = Property::sole();
        $this->assertSame('draft', $p->publication);
        $this->assertFalse($p->featured);
        $this->assertNull($p->meta_title);
        $this->assertSame($agent->id, $p->agent_id);
        $this->assertSame('MGR-0009', $p->reference);
    }

    public function test_submit_then_admin_sends_back_with_a_comment_the_agent_sees(): void
    {
        $agent = $this->user('agent');
        $this->actingAs($agent)->post('/agent/listings', $this->form() + ['action' => 'submit']);
        $p = Property::sole();
        $this->assertSame('pending_review', $p->publication);
        $this->assertDatabaseHas('activity_log', ['action' => 'property.submitted', 'subject_id' => $p->id]);

        $admin = $this->user('admin');
        $this->actingAs($admin)->post("/admin/listings/{$p->id}/send-back", [])->assertSessionHasErrors('comment');
        $this->post("/admin/listings/{$p->id}/send-back", ['comment' => 'Please add the plot size.'])->assertRedirect();
        $this->assertSame('draft', $p->fresh()->publication);

        $this->actingAs($agent)->get('/agent/listings')->assertSee('Please add the plot size.');
        $this->get("/agent/listings/{$p->id}/edit")->assertSee('Please add the plot size.');
        $this->post("/agent/listings/{$p->id}/submit")->assertRedirect();
        $this->actingAs($admin)->post("/admin/listings/{$p->id}/approve")->assertRedirect();
        $p->refresh();
        $this->assertSame('published', $p->publication);
        $this->assertNull($p->review_comment);
        $this->assertSame($admin->id, $p->approved_by);
        $this->assertNotNull($p->published_at);
    }

    public function test_availability_change_on_a_live_listing_applies_at_once(): void
    {
        $agent = $this->user('agent');
        $p = $this->agentListing($agent, 'published');
        $this->actingAs($agent)->put("/agent/listings/{$p->id}", $this->form(['availability' => 'reserved']))->assertRedirect();
        $this->assertSame(['published', 'reserved'], [$p->fresh()->publication, $p->fresh()->availability]);
        $this->post("/agent/listings/{$p->id}/availability", ['availability' => 'sold'])->assertRedirect();
        $this->assertSame(['published', 'sold'], [$p->fresh()->publication, $p->fresh()->availability]);
        $this->assertDatabaseHas('activity_log', ['action' => 'property.availability_changed', 'subject_id' => $p->id]);
    }

    public function test_other_changes_on_a_live_listing_send_it_back_for_approval_and_hide_it(): void
    {
        $agent = $this->user('agent');
        $p = $this->agentListing($agent, 'published');
        $this->assertTrue(Property::public()->whereKey($p->id)->exists());
        $this->actingAs($agent)->put("/agent/listings/{$p->id}", $this->form(['price' => '600000000']))->assertRedirect();
        $this->assertSame('pending_review', $p->fresh()->publication);
        $this->assertFalse(Property::public()->whereKey($p->id)->exists());

        foreach ([['description' => 'New text'], ['amenities' => []], ['bedrooms' => '6']] as $change) {
            $p->forceFill(['publication' => 'published'])->save();
            $this->put("/agent/listings/{$p->id}", $this->form(['price' => '600000000'] + $change))->assertRedirect();
            $this->assertSame('pending_review', $p->fresh()->publication, json_encode($change));
        }
    }

    public function test_archived_listings_are_read_only_for_agents(): void
    {
        $agent = $this->user('agent');
        $p = $this->agentListing($agent, 'archived');
        $this->actingAs($agent)->put("/agent/listings/{$p->id}", $this->form())->assertForbidden();
        $this->post("/agent/listings/{$p->id}/availability", ['availability' => 'sold'])->assertForbidden();
        $this->post("/agent/listings/{$p->id}/submit")->assertStatus(409);
    }

    // ---- Admins ----

    public function test_admins_create_company_listings_with_featured_and_seo_and_publish_directly(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/listings', $this->form(['featured' => '1', 'meta_title' => 'Mbezi family home', 'meta_description' => 'Five bedrooms.']))->assertRedirect();
        $p = Property::sole();
        $this->assertNull($p->agent_id);
        $this->assertTrue($p->featured);
        $this->assertSame('Mbezi family home', $p->meta_title);
        $this->post("/admin/listings/{$p->id}/approve")->assertRedirect();
        $this->assertTrue(Property::public()->whereKey($p->id)->exists());
    }

    public function test_admins_can_assign_a_listing_to_an_agent_and_edit_without_changing_its_status(): void
    {
        $agent = $this->user('agent');
        $p = $this->agentListing($agent, 'published');
        $this->actingAs($this->user('super_admin'))->put("/admin/listings/{$p->id}", $this->form(['price' => '1', 'agent_id' => $agent->id]))->assertRedirect();
        $this->assertSame('published', $p->fresh()->publication);
        $this->post('/admin/listings', $this->form(['agent_id' => $this->user('client')->id]))->assertSessionHasErrors('agent_id');
    }

    public function test_approval_actions_follow_the_status_rules(): void
    {
        $agent = $this->user('agent');
        $admin = $this->user('admin');
        $published = $this->agentListing($agent, 'published');
        $this->actingAs($admin)->post("/admin/listings/{$published->id}/approve")->assertStatus(409);
        $this->post("/admin/listings/{$published->id}/send-back", ['comment' => 'x'])->assertStatus(409);
        $this->post("/admin/listings/{$published->id}/archive")->assertRedirect();
        $this->assertFalse(Property::public()->whereKey($published->id)->exists());
        $this->post("/admin/listings/{$published->id}/archive")->assertStatus(409);
        $this->post("/admin/listings/{$published->id}/approve")->assertRedirect(); // publish again
        $this->assertSame('published', $published->fresh()->publication);
        $this->assertDatabaseHas('activity_log', ['action' => 'property.archived', 'subject_id' => $published->id]);
    }

    public function test_only_super_admins_delete_listings(): void
    {
        $p = $this->agentListing($this->user('agent'), 'published');
        $this->actingAs($this->user('admin'))->delete("/admin/listings/{$p->id}")->assertForbidden();
        $this->actingAs($this->user('super_admin'))->delete("/admin/listings/{$p->id}")->assertRedirect(route('admin.listings.index'));
        $this->assertSoftDeleted($p);
        $this->assertFalse(Property::public()->whereKey($p->id)->exists());
        $this->get("/admin/listings/{$p->id}/edit")->assertNotFound();
        $this->assertDatabaseHas('activity_log', ['action' => 'property.deleted', 'subject_id' => $p->id]);
    }

    public function test_roles_are_kept_to_their_own_area(): void
    {
        $p = $this->agentListing($this->user('agent'));
        auth()->logout();
        $this->get('/agent/listings')->assertRedirect(route('agent.login'));
        $this->get('/admin/listings')->assertRedirect(route('admin.login'));
        foreach ([$this->user('client'), $this->user('agent')] as $u) {
            $this->actingAs($u)->get('/admin/listings')->assertForbidden();
            $this->post("/admin/listings/{$p->id}/approve")->assertForbidden();
            $this->get('/admin/lists/categories')->assertForbidden();
        }
        foreach ([$this->user('client'), $this->user('admin')] as $u) {
            $this->actingAs($u)->get('/agent/listings')->assertForbidden();
        }
        $this->actingAs($this->user('agent', 'suspended'))->get('/agent/listings')->assertRedirect(route('agent.login')); // signed out (B15)
        $this->actingAs($this->user('admin'))->get('/admin/listings?status=draft')->assertOk()->assertSee($p->reference);
    }

    // ---- Public rule (B4, B7) ----

    public function test_only_published_listings_of_active_agents_or_the_company_are_public(): void
    {
        $agent = $this->user('agent');
        $live = $this->agentListing($agent, 'published');
        $this->agentListing($agent, 'draft');
        $this->agentListing($agent, 'pending_review');
        $this->agentListing($agent, 'archived');
        $company = $this->agentListing($agent, 'published');
        $company->forceFill(['agent_id' => null])->save();

        $this->assertEqualsCanonicalizing([$live->id, $company->id], Property::public()->pluck('id')->all());
        $agent->forceFill(['status' => 'suspended'])->save();
        $this->assertSame([$company->id], Property::public()->pluck('id')->all()); // hidden, not deleted
        $this->assertSame(5, Property::count());
        $agent->forceFill(['status' => 'active'])->save();
        $this->assertCount(2, Property::public()->get());
    }

    // ---- Lists ----

    public function test_admins_add_edit_and_switch_off_list_items(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/admin/lists/categories')->assertOk()->assertSee('Residential');
        $this->post('/admin/lists/amenities', ['name' => 'Solar power', 'sort_order' => 3])->assertRedirect();
        $this->assertDatabaseHas('amenities', ['name' => 'Solar power', 'slug' => 'solar-power', 'is_active' => true]);
        $this->post('/admin/lists/amenities', ['name' => 'Solar power'])->assertSessionHasErrors('name');

        $this->post('/admin/lists/locations', ['region' => 'Arusha', 'city' => 'Arusha', 'area' => 'Njiro'])->assertRedirect();
        $this->assertDatabaseHas('locations', ['area' => 'Njiro', 'slug' => 'njiro-arusha']);
        $this->post('/admin/lists/locations', ['region' => 'Arusha', 'city' => 'Arusha', 'area' => 'Njiro'])->assertSessionHasErrors('area');

        $land = Category::where('slug', 'land')->first();
        $this->put("/admin/lists/categories/{$land->id}", ['name' => 'Plots and land', 'sort_order' => 3])->assertRedirect();
        $land->refresh();
        $this->assertSame('Plots and land', $land->name);
        $this->assertSame('land', $land->slug); // the slug, which drives the form rules, never changes
        $this->assertFalse($land->is_active);
        $this->assertDatabaseHas('activity_log', ['action' => 'list.categories.updated', 'subject_id' => $land->id]);
        $this->get('/admin/lists/unknown')->assertNotFound();
    }

    public function test_the_forms_render_for_agents_and_admins(): void
    {
        $agent = $this->user('agent');
        $this->actingAs($agent)->get('/agent/listings/create')->assertOk()->assertSee('Save and send for approval')->assertDontSee('Featured on the home page');
        $p = $this->agentListing($agent, 'published');
        $this->get("/agent/listings/{$p->id}/edit")->assertOk()->assertSee('This listing is live');
        $this->actingAs($this->user('admin'))->get("/admin/listings/{$p->id}/edit")->assertOk()->assertSee('Featured on the home page')->assertSee('Archive');
        $this->actingAs($this->user('super_admin'))->get("/admin/listings/{$p->id}/edit")->assertSee('Delete listing');
    }
}
