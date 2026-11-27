<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Enquiry;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\AmenitySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Enquiries and leads (B10; DEC-017, DEC-049, DEC-080, DEC-104). */
class EnquiryTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, AmenitySeeder::class, PriceDisplayOptionSeeder::class]);
    }

    private function user(string $role, string $status = 'active'): User
    {
        $u = User::factory()->create(['password' => 'correct-horse-1']);
        $u->forceFill(['role' => $role, 'status' => $status])->save();

        return $u;
    }

    private function listing(string $tx = 'sale', ?User $agent = null, string $publication = 'published'): Property
    {
        $p = Property::createWith([
            'category_id' => Category::where('slug', 'residential')->value('id'),
            'location_id' => Location::where('area', 'Masaki')->value('id'),
            'transaction' => $tx, 'rent_term' => $tx === 'rent' ? 'month' : null, 'price' => 1000, 'currency' => 'USD',
            'price_display_option_id' => PriceDisplayOption::where('code', 'fixed')->value('id'),
            'bedrooms' => 3, 'bathrooms' => 2, 'availability' => 'available',
        ], ['title' => 'House '.(++$this->n), 'highlights' => []], [], $agent, $agent ?? User::factory()->create(), $publication);
        $p->forceFill(['published_at' => $publication === 'published' ? now() : null])->save();

        return $p;
    }

    private function payload(array $over = []): array
    {
        return array_merge([
            'name' => 'Neema Mushi', 'email' => 'neema@example.test', 'phone' => '+255 712 000 111',
            'type' => 'General enquiry', 'message' => 'Please call me about your services.', 'consent' => true,
        ], $over);
    }

    private function lead(array $attrs = []): Enquiry
    {
        $e = new Enquiry(['name' => 'Visitor', 'email' => 'visitor@example.test', 'phone' => '+255 700 000 000', 'message' => 'Hello there, more details please.', 'source' => 'contact_form', 'type_label' => 'General enquiry']);
        $e->forceFill(array_merge(['route' => 'general', 'status' => 'new', 'consent_at' => now()], $attrs))->save();

        return $e;
    }

    public static function routes(): array
    {
        return [
            ['Buying a property', 'sales'], ['Selling a property', 'sales'], ['Renting a property', 'rentals'],
            ['Letting my property', 'rentals'], ['Property management', 'management'], ['Investment advice', 'sales'],
            ['General enquiry', 'general'], ['Help with this website or my account', 'support'],
        ];
    }

    #[DataProvider('routes')]
    public function test_choice_decides_the_mailbox(string $type, string $route): void
    {
        $this->postJson('/api/enquiries', $this->payload(['type' => $type]))->assertCreated();
        $e = Enquiry::sole();
        $this->assertSame($route, $e->route);
        $this->assertSame($type, $e->type_label);
        $this->assertSame('new', $e->status);
        $this->assertNotNull($e->consent_at);
    }

    public function test_property_enquiry_routes_by_listing_and_links_the_agent(): void
    {
        $agent = $this->user('agent');
        $rent = $this->listing('rent', $agent);
        $sale = $this->listing('sale');

        $this->postJson('/api/enquiries', $this->payload(['type' => null, 'property' => $rent->reference]))->assertCreated();
        $this->postJson('/api/enquiries', $this->payload(['type' => 'Selling a property', 'property' => $sale->reference]))->assertCreated();

        [$a, $b] = Enquiry::orderBy('id')->get();
        $this->assertSame(['rentals', $rent->id, $agent->id, 'property_form'], [$a->route, $a->property_id, $a->agent_id, $a->source]);
        $this->assertSame(['sales', $sale->id, null], [$b->route, $b->property_id, $b->agent_id]);
        $this->assertSame('rentals@masakigreenrealty.co.tz', $a->mailbox());
    }

    public function test_hidden_or_unknown_listing_is_refused(): void
    {
        $draft = $this->listing('sale', null, 'draft');
        foreach ([$draft->reference, 'MGR-9999'] as $ref) {
            $this->postJson('/api/enquiries', $this->payload(['property' => $ref]))->assertUnprocessable()->assertJsonValidationErrors('property');
        }
        $this->assertSame(0, Enquiry::count());
    }

    public function test_input_is_validated(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $this->postJson('/api/enquiries', $this->payload(['email' => null, 'phone' => null]))->assertJsonValidationErrors(['email', 'phone']);
        $this->postJson('/api/enquiries', $this->payload(['email' => 'not-an-email']))->assertJsonValidationErrors('email');
        $this->postJson('/api/enquiries', $this->payload(['phone' => 'call me']))->assertJsonValidationErrors('phone');
        $this->postJson('/api/enquiries', $this->payload(['message' => 'Hi']))->assertJsonValidationErrors('message');
        $this->postJson('/api/enquiries', $this->payload(['type' => 'Something else']))->assertJsonValidationErrors('type');
        $this->postJson('/api/enquiries', $this->payload(['type' => null]))->assertJsonValidationErrors('type');
        $this->postJson('/api/enquiries', $this->payload(['consent' => false]))->assertJsonValidationErrors('consent');
        $this->postJson('/api/enquiries', $this->payload(['name' => '']))->assertJsonValidationErrors('name');
        $this->assertSame(0, Enquiry::count());
        // phone only is fine
        $this->postJson('/api/enquiries', $this->payload(['email' => null]))->assertCreated();
    }

    public function test_spam_trap_looks_successful_but_keeps_nothing(): void
    {
        $this->postJson('/api/enquiries', $this->payload(['website' => 'http://spam.example']))->assertCreated();
        $this->assertSame(0, Enquiry::count());
    }

    public function test_five_enquiries_per_ten_minutes(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/enquiries', $this->payload())->assertCreated();
        }
        $this->postJson('/api/enquiries', $this->payload())->assertStatus(429);
        // other limits are not affected (K-019)
        $this->postJson('/api/agent-applications', [])->assertUnprocessable();
        $this->travel(11)->minutes();
        $this->postJson('/api/enquiries', $this->payload())->assertCreated();
    }

    public function test_admin_sees_every_lead_with_contact_details(): void
    {
        $agent = $this->user('agent');
        $own = $this->lead(['agent_id' => $agent->id, 'name' => 'Agent Lead']);
        $this->lead(['name' => 'Office Lead']);
        foreach (['admin', 'super_admin'] as $role) {
            $admin = $this->user($role);
            $this->actingAs($admin)->get('/admin/enquiries')->assertOk()->assertSee('Agent Lead')->assertSee('Office Lead');
            $this->actingAs($admin)->get("/admin/enquiries/{$own->id}")->assertOk()
                ->assertSee('visitor@example.test')->assertSee('+255 700 000 000')->assertSee('info@masakigreenrealty.co.tz');
            $this->flushSession();
        }
    }

    public function test_agent_sees_only_own_and_assigned_leads_without_contact_details(): void
    {
        $agent = $this->user('agent');
        $other = $this->user('agent');
        $own = $this->lead(['agent_id' => $agent->id, 'name' => 'Own Lead']);
        $assigned = $this->lead(['assigned_to' => $agent->id, 'name' => 'Assigned Lead']);
        $foreign = $this->lead(['agent_id' => $other->id, 'name' => 'Foreign Lead']);
        $office = $this->lead(['name' => 'Office Lead']);

        $this->actingAs($agent)->get('/agent/enquiries')->assertOk()
            ->assertSee('Own Lead')->assertSee('Assigned Lead')->assertDontSee('Foreign Lead')->assertDontSee('Office Lead');
        foreach ([$own, $assigned] as $e) {
            $this->get("/agent/enquiries/{$e->id}")->assertOk()->assertSee($e->name)
                ->assertDontSee('visitor@example.test')->assertDontSee('+255 700 000 000')->assertDontSee('masakigreenrealty.co.tz');
        }
        foreach ([$foreign, $office] as $e) {
            $this->get("/agent/enquiries/{$e->id}")->assertForbidden();
            $this->post("/agent/enquiries/{$e->id}/status", ['status' => 'closed'])->assertForbidden();
            $this->post("/agent/enquiries/{$e->id}/notes", ['note' => 'x'])->assertForbidden();
        }
        // no searching by contact details they can't see
        $this->get('/agent/enquiries?q=visitor@example')->assertOk()->assertDontSee('Own Lead');
        // no reassign, no export, no admin pages
        $this->post("/admin/enquiries/{$own->id}/reassign", ['assigned_to' => $agent->id])->assertForbidden();
        $this->get('/admin/enquiries/export')->assertForbidden();
        $this->get('/admin/enquiries')->assertForbidden();
    }

    public function test_agent_can_update_status_and_add_notes_on_own_lead(): void
    {
        $agent = $this->user('agent');
        $e = $this->lead(['agent_id' => $agent->id]);
        $this->actingAs($agent)->post("/agent/enquiries/{$e->id}/status", ['status' => 'contacted'])->assertRedirect();
        $this->post("/agent/enquiries/{$e->id}/status", ['status' => 'deleted'])->assertSessionHasErrors('status');
        $this->post("/agent/enquiries/{$e->id}/notes", ['note' => 'Called the office for the number.'])->assertRedirect();

        $e->refresh();
        $this->assertSame('contacted', $e->status);
        $this->assertSame('Called the office for the number.', $e->notes()->sole()->note);
        $this->assertSame($agent->id, $e->notes()->sole()->user_id);
        $this->assertSame(1, DB::table('activity_log')->where('action', 'enquiry.status_changed')->count());
        $this->get("/agent/enquiries/{$e->id}")->assertSee('Called the office for the number.');
    }

    public function test_suspended_agent_and_clients_have_no_access(): void
    {
        $suspended = $this->user('agent', 'suspended');
        $e = $this->lead(['agent_id' => $suspended->id]);
        $this->actingAs($suspended)->get('/agent/enquiries')->assertRedirect(route('agent.login')); // signed out (B15)
        $this->assertGuest();
        $this->flushSession();
        $client = $this->user('client');
        $this->actingAs($client)->get('/agent/enquiries')->assertForbidden();
        $this->get('/admin/enquiries')->assertForbidden();
        $this->get("/admin/enquiries/{$e->id}")->assertForbidden();
        $this->flushSession();
        auth()->logout();
        $this->get('/admin/enquiries')->assertRedirect('/admin/login');
    }

    public function test_admin_reassigns_and_the_agent_then_sees_the_lead(): void
    {
        $admin = $this->user('admin');
        $agent = $this->user('agent');
        $e = $this->lead();
        $this->actingAs($admin)->post("/admin/enquiries/{$e->id}/reassign", ['assigned_to' => $agent->id])->assertRedirect();
        $this->assertSame($agent->id, $e->fresh()->assigned_to);
        $this->post("/admin/enquiries/{$e->id}/reassign", ['assigned_to' => $this->user('client')->id])->assertSessionHasErrors('assigned_to');
        $this->post("/admin/enquiries/{$e->id}/reassign", ['assigned_to' => $this->user('agent', 'suspended')->id])->assertSessionHasErrors('assigned_to');
        $this->assertSame(1, DB::table('activity_log')->where('action', 'enquiry.reassigned')->count());

        $this->flushSession();
        $this->actingAs($agent)->get("/agent/enquiries/{$e->id}")->assertOk();

        $this->flushSession();
        $this->actingAs($admin)->post("/admin/enquiries/{$e->id}/reassign", ['assigned_to' => ''])->assertRedirect();
        $this->assertNull($e->fresh()->assigned_to);
    }

    public function test_admin_filters_and_exports_csv(): void
    {
        $admin = $this->user('admin');
        $agent = $this->user('agent');
        $this->lead(['name' => 'Sales Person', 'route' => 'sales', 'agent_id' => $agent->id]);
        $this->lead(['name' => '=HYPERLINK("x")', 'route' => 'rentals', 'status' => 'closed']);

        $this->actingAs($admin)->get('/admin/enquiries?route=sales')->assertSee('Sales Person')->assertDontSee('HYPERLINK');
        $this->get('/admin/enquiries?status=closed')->assertSee('HYPERLINK')->assertDontSee('Sales Person');
        $this->get("/admin/enquiries?agent={$agent->id}")->assertSee('Sales Person')->assertDontSee('HYPERLINK');
        $this->get('/admin/enquiries?q=visitor@example')->assertSee('Sales Person');

        $csv = $this->get('/admin/enquiries/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringContainsString('Received,Status,Mailbox', $csv);
        $this->assertStringContainsString('sales@masakigreenrealty.co.tz', $csv);
        $this->assertStringContainsString('visitor@example.test', $csv);
        $this->assertStringContainsString("\"'=HYPERLINK(\"\"x\"\")\"", $csv); // formula escaped
        $only = $this->get('/admin/enquiries/export?route=sales')->streamedContent();
        $this->assertStringNotContainsString('HYPERLINK', $only);
        $this->assertSame(2, DB::table('activity_log')->where('action', 'enquiry.exported')->count());
    }
}
