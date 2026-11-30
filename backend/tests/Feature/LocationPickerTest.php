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

/** Typed locations on listings (B21, DEC-124; spec plan/docs/LOCATION_PICKER_SPEC.md §8). */
class LocationPickerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, AmenitySeeder::class, PriceDisplayOptionSeeder::class]);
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
            'title' => '3-Bedroom House',
            'category_id' => Category::where('slug', 'residential')->value('id'),
            'location_id' => Location::where('area', 'Masaki')->value('id'),
            'transaction' => 'sale',
            'price_display_option_id' => PriceDisplayOption::where('code', 'negotiable')->value('id'),
            'price' => '450000000',
            'currency' => 'TZS',
            'bedrooms' => '3',
            'bathrooms' => '2',
            'availability' => 'available',
            'amenities' => [Amenity::orderBy('id')->value('id')],
        ], $over);
    }

    private function adding(string $area, string $city = 'Dar es Salaam', string $region = 'Dar es Salaam', array $extra = []): array
    {
        return $this->form(['location_id' => '', 'new_location' => ['area' => $area, 'city' => $city, 'region' => $region] + $extra]);
    }

    private function search(User $u, string $q): array
    {
        $area = $u->isAdmin() ? 'admin' : 'agent';

        return $this->actingAs($u)->getJson("/{$area}/locations/search?q=".urlencode($q))->assertOk()->json();
    }

    // ---- Adding by typing ----

    public function test_admin_adds_a_new_location_by_typing_and_it_is_live_at_once(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/listings', $this->adding('Kigamboni'))->assertRedirect()->assertSessionHasNoErrors();

        $l = Location::where('area', 'Kigamboni')->sole();
        $this->assertTrue($l->is_reviewed);
        $this->assertTrue($l->is_active);
        $this->assertSame($admin->id, $l->created_by);
        $this->assertSame('kigamboni-dar-es-salaam', $l->slug);
        $this->assertSame($l->id, Property::sole()->location_id);
        $this->assertDatabaseHas('activity_log', ['action' => 'list.locations.added', 'subject_id' => $l->id, 'user_id' => $admin->id]);
    }

    public function test_agent_adds_one_unreviewed_and_only_that_agent_sees_it_in_suggestions(): void
    {
        $jane = $this->user('agent');
        $other = $this->user('agent');
        $admin = $this->user('admin');
        $this->actingAs($jane)->post('/agent/listings', $this->adding('Kigamboni') + ['action' => 'save'])->assertSessionHasNoErrors();

        $l = Location::where('area', 'Kigamboni')->sole();
        $this->assertFalse($l->is_reviewed);
        $this->assertSame($jane->id, $l->created_by);
        $log = \DB::table('activity_log')->where('action', 'list.locations.added')->sole();
        $this->assertTrue(json_decode($log->details, true)['unreviewed']);

        $this->assertSame(['Kigamboni, Dar es Salaam'], array_column($this->search($jane, 'kig'), 'label'));
        $this->assertSame([], $this->search($other, 'kig'));
        $forAdmin = $this->search($admin, 'kig');
        $this->assertTrue($forAdmin[0]['unreviewed']);

        // The other agent can't send its id either
        $this->actingAs($other)->post('/agent/listings', $this->form(['location_id' => $l->id]) + ['action' => 'save'])
            ->assertSessionHasErrors('location_id');
    }

    public function test_capitals_and_extra_spaces_reuse_the_existing_location(): void
    {
        $admin = $this->user('admin');
        $before = Location::count();
        foreach (['masaki', '  MASAKI ', 'Masaki  '] as $typed) {
            $this->actingAs($admin)->post('/admin/listings', $this->adding($typed, ' dar es  salaam', 'DAR ES SALAAM'))->assertSessionHasNoErrors();
        }
        $this->assertSame($before, Location::count());
        $masaki = Location::where('area', 'Masaki')->value('id');
        $this->assertSame([$masaki, $masaki, $masaki], Property::pluck('location_id')->all());
    }

    public function test_typed_values_are_cleaned_but_keep_the_persons_spelling(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/listings', $this->adding('  Kigamboni   Kusini (Ferry) ', 'Temeke', 'Dar es Salaam'))->assertSessionHasNoErrors();
        $l = Location::latest('id')->first();
        $this->assertSame('Kigamboni Kusini (Ferry)', $l->area);
        $this->assertSame('Kigamboni Kusini (Ferry), Temeke, Dar es Salaam', $l->label());
    }

    public function test_city_and_region_are_required_for_a_new_area(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/listings', $this->adding('Kigamboni', '', ' '))
            ->assertSessionHasErrors(['new_location.city', 'new_location.region']);
        $this->assertSame(0, Location::where('area', 'Kigamboni')->count());
    }

    public function test_a_switched_off_match_can_be_switched_on_by_admin_but_not_by_agent(): void
    {
        Location::where('area', 'Kariakoo')->update(['is_active' => false]);
        $before = Location::count();

        $this->actingAs($this->user('agent'))->post('/agent/listings', $this->adding('kariakoo') + ['action' => 'save'])
            ->assertSessionHasErrors(['new_location.area' => 'Kariakoo is in the list but switched off. Pick another area, or ask an admin to switch it back on.']);

        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/listings', $this->adding('Kariakoo'))
            ->assertSessionHasErrors(['new_location.reactivate' => 'Kariakoo is in the list but switched off. Switch it back on?']);
        $this->assertSame(0, Property::count());

        $this->actingAs($admin)->post('/admin/listings', $this->adding('Kariakoo', extra: ['reactivate' => '1']))->assertSessionHasNoErrors();
        $k = Location::where('area', 'Kariakoo')->sole();
        $this->assertTrue($k->is_active);
        $this->assertSame($k->id, Property::sole()->location_id);
        $this->assertSame($before, Location::count());
    }

    public function test_failed_listing_validation_creates_no_location(): void
    {
        $this->actingAs($this->user('agent'))->post('/agent/listings', array_merge($this->adding('Kigamboni'), ['title' => '']) + ['action' => 'save'])
            ->assertSessionHasErrors('title');
        $this->assertSame(0, Location::where('area', 'Kigamboni')->count());
    }

    public function test_a_failed_save_after_validation_rolls_back_the_new_location(): void
    {
        $admin = $this->user('admin');
        Property::creating(fn () => throw new \RuntimeException('disk full')); // the listing fails after the location step
        $this->withoutExceptionHandling();
        try {
            $this->actingAs($admin)->post('/admin/listings', $this->adding('Kigamboni'));
            $this->fail('Expected the save to fail');
        } catch (\RuntimeException $e) {
            $this->assertSame('disk full', $e->getMessage());
        }
        $this->assertSame(0, Location::where('area', 'Kigamboni')->count());
    }

    public function test_choosing_without_a_location_explains_what_to_do(): void
    {
        $this->actingAs($this->user('agent'))->post('/agent/listings', $this->form(['location_id' => '']) + ['action' => 'save'])
            ->assertSessionHasErrors(['location_id' => 'Choose a location, or add a new area.']);
    }

    public function test_an_agent_changing_a_live_listing_to_a_new_area_sends_it_back_for_approval(): void
    {
        $agent = $this->user('agent');
        $this->actingAs($agent)->post('/agent/listings', $this->form() + ['action' => 'save']);
        $p = Property::sole();
        $p->forceFill(['publication' => 'published', 'published_at' => now()])->save();

        $this->actingAs($agent)->put("/agent/listings/{$p->id}", $this->adding('Kigamboni'))->assertSessionHasNoErrors();
        $this->assertSame('pending_review', $p->fresh()->publication);
        $this->assertSame(Location::where('area', 'Kigamboni')->value('id'), $p->fresh()->location_id);
    }

    public function test_admin_cannot_move_a_live_listing_to_an_unreviewed_location(): void
    {
        $agent = $this->user('agent');
        $admin = $this->user('admin');
        $this->actingAs($agent)->post('/agent/listings', $this->adding('Kigamboni') + ['action' => 'save']);
        $unreviewed = Location::where('area', 'Kigamboni')->sole();
        $this->actingAs($admin)->post('/admin/listings', $this->form());
        $live = Property::latest('id')->first();
        $live->forceFill(['publication' => 'published', 'published_at' => now()])->save();

        $this->actingAs($admin)->put("/admin/listings/{$live->id}", $this->form(['location_id' => $unreviewed->id]))->assertSessionHasErrors('location_id');
        $this->assertNotSame($unreviewed->id, $live->fresh()->location_id);
    }

    // ---- Admin > Lists > Locations ----

    public function test_lists_page_uses_the_same_duplicate_check(): void
    {
        $admin = $this->user('admin');
        $before = Location::count();
        $this->actingAs($admin)->post('/admin/lists/locations', ['region' => ' dar es salaam', 'city' => 'DAR ES SALAAM', 'area' => 'masaki '])
            ->assertSessionHasErrors(['area' => 'Masaki, Dar es Salaam is already in the list.']);
        $this->assertSame($before, Location::count());

        $this->actingAs($admin)->post('/admin/lists/locations', ['region' => 'Dar es Salaam', 'city' => 'Dar  es Salaam', 'area' => ' Kigamboni '])->assertSessionHasNoErrors();
        $k = Location::where('area', 'Kigamboni')->sole();
        $this->assertSame('Dar es Salaam', $k->city);
        $this->assertTrue($k->is_reviewed);
        $this->assertSame($admin->id, $k->created_by);

        // Editing into an existing name is refused too
        $this->actingAs($admin)->put("/admin/lists/locations/{$k->id}", ['region' => 'Dar es Salaam', 'city' => 'Dar es Salaam', 'area' => 'MSASANI', 'is_active' => '1'])
            ->assertSessionHasErrors('area');
    }

    public function test_needs_review_list_approve_rename_and_merge(): void
    {
        $jane = $this->user('agent');
        $jane->forceFill(['name' => 'Jane Agent'])->save();
        $admin = $this->user('admin');
        foreach (['Kigamboni', 'Kigamboni Kusini', 'Mbweni'] as $area) {
            $this->actingAs($jane)->post('/agent/listings', $this->adding($area) + ['action' => 'save'])->assertSessionHasNoErrors();
        }
        $this->actingAs($jane)->post('/agent/listings', $this->adding('kigamboni kusini') + ['action' => 'save']); // reuses her own
        [$kig, $kusini, $mbweni] = ['Kigamboni', 'Kigamboni Kusini', 'Mbweni'];
        $kig = Location::where('area', $kig)->sole();
        $kusini = Location::where('area', $kusini)->sole();
        $mbweni = Location::where('area', $mbweni)->sole();

        $this->actingAs($admin)->get('/admin/lists/locations?show=review')->assertOk()
            ->assertSee('Needs review (3)')->assertSee('Jane Agent')->assertSee('Kigamboni Kusini')->assertSee('Approve');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('New locations to review');

        // Approve
        $this->actingAs($admin)->post("/admin/lists/locations/{$kig->id}/approve")->assertRedirect();
        $this->assertTrue($kig->fresh()->is_reviewed);

        // Rename: duplicate check, then approved with a fresh slug (never public before)
        $this->actingAs($admin)->put("/admin/lists/locations/{$mbweni->id}", ['region' => 'Dar es Salaam', 'city' => 'Dar es Salaam', 'area' => 'kigamboni', 'is_active' => '1'])
            ->assertSessionHasErrors('area');
        $this->assertFalse($mbweni->fresh()->is_reviewed);
        $this->actingAs($admin)->put("/admin/lists/locations/{$mbweni->id}", ['region' => 'Dar es Salaam', 'city' => 'Kinondoni', 'area' => 'Mbweni Teta', 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $mbweni->refresh();
        $this->assertTrue($mbweni->is_reviewed);
        $this->assertSame('mbweni-teta-kinondoni', $mbweni->slug);

        // Merge into an unreviewed location is refused; into a reviewed one moves the listings
        $this->actingAs($admin)->post("/admin/lists/locations/{$kusini->id}/merge", ['into' => $kusini->id])->assertSessionHasErrors('into');
        $this->actingAs($admin)->post("/admin/lists/locations/{$kusini->id}/merge", ['into' => $kig->id])
            ->assertSessionHas('status', 'Merged Kigamboni Kusini, Dar es Salaam into Kigamboni, Dar es Salaam (2 listings moved).');
        $this->assertNull(Location::find($kusini->id));
        $this->assertSame(3, Property::where('location_id', $kig->id)->count());
        $log = \DB::table('activity_log')->where('action', 'list.locations.merged')->sole();
        $this->assertStringContainsString('merged Kigamboni Kusini, Dar es Salaam into Kigamboni, Dar es Salaam, 2 listings moved', $log->details);
        $this->actingAs($this->user('super_admin'))->get('/admin/activity')->assertOk()->assertSee('Locations merged (merged Kigamboni Kusini', false);
    }

    public function test_reviewed_locations_can_be_merged_too_and_soft_deleted_listings_move(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/listings', $this->form(['location_id' => Location::where('area', 'Mbezi Beach (Africana)')->value('id')]));
        $p = Property::sole();
        $p->delete();
        $from = Location::where('area', 'Mbezi Beach (Africana)')->sole();
        $into = Location::where('area', 'Mbezi Beach')->sole();

        $this->actingAs($admin)->post("/admin/lists/locations/{$from->id}/merge", ['into' => $into->id])->assertSessionHasNoErrors();
        $this->assertNull(Location::find($from->id));
        $this->assertSame($into->id, Property::withTrashed()->sole()->location_id);
    }

    public function test_agents_cannot_review_locations(): void
    {
        $agent = $this->user('agent');
        $l = Location::where('area', 'Masaki')->sole();
        $this->actingAs($agent)->post("/admin/lists/locations/{$l->id}/approve")->assertForbidden();
        $this->actingAs($agent)->post("/admin/lists/locations/{$l->id}/merge", ['into' => 1])->assertForbidden();
    }

    // ---- Listing approval and the public site ----

    public function test_a_listing_with_an_unreviewed_location_cannot_be_approved_until_the_location_is_reviewed(): void
    {
        $agent = $this->user('agent');
        $admin = $this->user('admin');
        $this->actingAs($agent)->post('/agent/listings', $this->adding('Kigamboni') + ['action' => 'submit'])->assertSessionHasNoErrors();
        $p = Property::sole();
        $l = Location::where('area', 'Kigamboni')->sole();

        $this->actingAs($admin)->get("/admin/listings/{$p->id}/edit")->assertOk()
            ->assertSee('New location from')->assertSee('Kigamboni, Dar es Salaam')->assertSee('Review the new location above first');
        $this->actingAs($admin)->post("/admin/listings/{$p->id}/approve")->assertSessionHasErrors('location');
        $this->assertSame('pending_review', $p->fresh()->publication);
        $this->assertSame([], collect($this->getJson('/api/property-filters')->json('locations'))->flatMap(fn ($r) => collect($r['cities'])->flatMap(fn ($c) => collect($c['areas'])->pluck('area')))->filter(fn ($a) => $a === 'Kigamboni')->values()->all());

        $this->actingAs($admin)->post("/admin/lists/locations/{$l->id}/approve");
        $this->actingAs($admin)->post("/admin/listings/{$p->id}/approve")->assertSessionHasNoErrors();
        $this->assertSame('published', $p->fresh()->publication);

        $areas = collect($this->getJson('/api/property-filters')->json('locations'))
            ->flatMap(fn ($r) => collect($r['cities'])->flatMap(fn ($c) => $c['areas']))->keyBy('area');
        $this->assertSame(1, $areas['Kigamboni']['count']);
        $this->getJson('/api/properties?area=Kigamboni')->assertJsonPath('meta.total', 1);
        $this->getJson('/api/properties?q=kigamboni')->assertJsonPath('meta.total', 1);
    }

    // ---- The search address ----

    public function test_search_ranks_word_starts_first_and_matches_city_and_region(): void
    {
        $admin = $this->user('admin');
        $this->assertSame('Masaki, Dar es Salaam', $this->search($admin, 'Mas')[0]['label']);
        $this->assertSame(['Kisemvule, Mkuranga, Pwani'], array_column($this->search($admin, 'pwani'), 'label'));
        $mbezi = array_column($this->search($admin, 'mbezi'), 'label');
        $this->assertSame(['Mbezi Beach, Dar es Salaam', 'Mbezi Beach (Africana), Dar es Salaam'], $mbezi);
        $this->assertCount(10, $this->search($admin, 'dar')); // at most 10
        $this->assertSame([], $this->search($admin, '   '));
        $first = $this->search($admin, 'oyster')[0];
        $this->assertSame(['id', 'label', 'area', 'city', 'region', 'unreviewed'], array_keys($first));
    }

    public function test_search_is_for_staff_only_and_rate_limited(): void
    {
        $this->getJson('/agent/locations/search?q=mas')->assertUnauthorized();
        $this->getJson('/admin/locations/search?q=mas')->assertUnauthorized();
        $client = $this->user('client');
        $this->actingAs($client)->getJson('/agent/locations/search?q=mas')->assertForbidden();
        $this->actingAs($client)->getJson('/admin/locations/search?q=mas')->assertForbidden();
        $agent = $this->user('agent');
        $this->actingAs($agent)->getJson('/admin/locations/search?q=mas')->assertForbidden();

        $agent = $this->user('agent'); // a fresh agent: refused requests above count towards the limit too
        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($agent)->getJson('/agent/locations/search?q=mas')->assertOk();
        }
        $this->actingAs($agent)->getJson('/agent/locations/search?q=mas')->assertStatus(429);
    }

    public function test_listing_form_renders_the_field_with_a_no_script_fallback(): void
    {
        $this->actingAs($this->user('agent'))->get('/agent/listings/create')->assertOk()
            ->assertSee('id="loc-field"', false)
            ->assertSee('data-search-url="'.url('/agent/locations/search').'"', false)
            ->assertSee('Not in the list? Add a new area')
            ->assertSee('name="new_location[area]"', false)
            ->assertSee('<option value="Dar es Salaam">', false)
            ->assertDontSee('<script>', false);
    }
}
