<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Admin-managed price display options (F18; DEC-039, DEC-051, DEC-099). */
class PriceDisplayListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, PriceDisplayOptionSeeder::class]);
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'status' => 'active'])->save();

        return $u;
    }

    public function test_admins_rename_add_and_switch_off_options_and_the_api_shows_the_label(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/admin/lists/price-display')->assertOk()->assertSee('Slightly negotiable')->assertSee('No (price hidden)');

        $neg = PriceDisplayOption::where('code', 'negotiable')->first();
        $this->put("/admin/lists/price-display/{$neg->id}", ['label' => 'Open to offers', 'sort_order' => 2, 'is_active' => '1'])->assertRedirect();
        $this->assertSame(['negotiable', 'Open to offers'], [$neg->fresh()->code, $neg->fresh()->label]); // code never changes

        $this->post('/admin/lists/price-display', ['label' => 'Price per acre', 'shows_price' => '1'])->assertRedirect();
        $this->post('/admin/lists/price-display', ['label' => 'Price per acre'])->assertSessionHasErrors('label');
        $new = PriceDisplayOption::where('code', 'price_per_acre')->sole();
        $this->assertTrue($new->shows_price && $new->is_active);
        $this->post('/admin/lists/price-display', ['label' => 'Ask the agent', 'shows_price' => '0']);
        $this->assertFalse(PriceDisplayOption::where('code', 'ask_the_agent')->value('shows_price'));

        $p = Property::createWith([
            'category_id' => Category::where('slug', 'land')->value('id'), 'location_id' => Location::where('area', 'Kisemvule')->value('id'),
            'transaction' => 'sale', 'price' => 5000, 'currency' => 'USD', 'availability' => 'available', 'land_m2' => 4000,
            'price_display_option_id' => $new->id,
        ], ['title' => 'Plot'], [], null, $this->user('admin'), 'published');
        $p->forceFill(['published_at' => now()])->save();
        $this->getJson("/api/properties/{$p->slug}")->assertJsonPath('property.price.display', ['code' => 'price_per_acre', 'label' => 'Price per acre'])
            ->assertJsonPath('property.price.amount', 5000);

        $fixed = PriceDisplayOption::where('code', 'fixed')->first();
        $this->put("/admin/lists/price-display/{$fixed->id}", ['label' => 'Fixed', 'sort_order' => 1])->assertRedirect(); // switched off
        $this->assertFalse($fixed->fresh()->is_active);
        $this->assertDatabaseHas('activity_log', ['action' => 'list.price-display.updated', 'subject_id' => $fixed->id]);
    }

    public function test_the_last_active_option_cannot_be_switched_off(): void
    {
        $this->actingAs($this->user('admin'));
        $options = PriceDisplayOption::all();
        foreach ($options->slice(1) as $o) {
            $o->forceFill(['is_active' => false])->save();
        }
        $last = $options->first();
        $this->put("/admin/lists/price-display/{$last->id}", ['label' => $last->label, 'sort_order' => 1])->assertSessionHasErrors('is_active');
        $this->assertTrue($last->fresh()->is_active);
    }

    public function test_only_admins_manage_the_list(): void
    {
        foreach (['agent', 'client'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/lists/price-display')->assertForbidden();
            $this->post('/admin/lists/price-display', ['label' => 'X'])->assertForbidden();
        }
        $this->assertSame(5, PriceDisplayOption::count());
    }
}
