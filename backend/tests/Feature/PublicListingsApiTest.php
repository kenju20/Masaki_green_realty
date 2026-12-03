<?php

namespace Tests\Feature;

use App\Models\AgentDisplaySetting;
use App\Models\AgentProfile;
use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use Database\Seeders\AmenitySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Public listings API (B7; DEC-008, DEC-009, DEC-023, DEC-086). */
class PublicListingsApiTest extends TestCase
{
    use RefreshDatabase;

    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, AmenitySeeder::class, PriceDisplayOptionSeeder::class]);
    }

    private function make(array $o = []): Property
    {
        $o += [
            'title' => 'Listing '.(++$this->n), 'cat' => 'residential', 'area' => 'Masaki', 'tx' => 'sale', 'price' => 1000, 'cur' => 'USD',
            'opt' => 'fixed', 'beds' => 3, 'baths' => 2, 'size' => null, 'land' => null, 'availability' => 'available',
            'publication' => 'published', 'featured' => false, 'days_ago' => $this->n, 'agent' => null, 'amenities' => [], 'short' => null,
        ];
        $p = Property::createWith([
            'category_id' => Category::where('slug', $o['cat'])->value('id'),
            'location_id' => Location::where('area', $o['area'])->value('id'),
            'transaction' => $o['tx'], 'rent_term' => $o['tx'] === 'rent' ? 'month' : null,
            'price' => $o['price'], 'currency' => $o['cur'],
            'price_display_option_id' => PriceDisplayOption::where('code', $o['opt'])->value('id'),
            'bedrooms' => $o['beds'], 'bathrooms' => $o['baths'], 'size_m2' => $o['size'], 'land_m2' => $o['land'],
            'availability' => $o['availability'],
        ], ['title' => $o['title'], 'short_description' => $o['short'], 'highlights' => ['Nice view']],
            Amenity::whereIn('name', $o['amenities'])->pluck('id')->all(), $o['agent'], $o['agent'] ?? User::factory()->create(), $o['publication']);
        $p->forceFill(['featured' => $o['featured'], 'published_at' => $o['publication'] === 'published' ? now()->subDays($o['days_ago']) : null])->save();

        return $p;
    }

    private function refs(string $query): array
    {
        return collect($this->getJson('/api/properties?'.$query)->assertOk()->json('data'))->pluck('reference')->all();
    }

    public function test_only_public_available_or_reserved_listings_are_searchable(): void
    {
        $agent = User::factory()->create();
        $agent->forceFill(['role' => 'agent', 'status' => 'active'])->save();
        $live = $this->make();
        $reserved = $this->make(['availability' => 'reserved']);
        $sold = $this->make(['availability' => 'sold']);
        foreach (['draft', 'pending_review', 'archived'] as $pub) {
            $this->make(['publication' => $pub]);
        }
        $deleted = $this->make();
        $deleted->delete();
        $suspendedAgents = $this->make(['agent' => $agent]);
        $agent->forceFill(['status' => 'suspended'])->save();

        $this->assertEqualsCanonicalizing([$live->reference, $reserved->reference], $this->refs(''));
        $this->getJson('/api/properties')->assertJsonPath('meta.total', 2);
        // a sold listing still opens by its address, marked not available
        $this->getJson("/api/properties/{$sold->slug}")->assertOk()->assertJsonPath('property.available', false)->assertJsonPath('property.availability', 'sold');
        // deleted after being listed: "gone" with similar listings (B14, DEC-116)
        $this->getJson("/api/properties/{$deleted->slug}")->assertStatus(410)->assertJsonPath('gone', true)->assertJsonStructure(['similar']);
        foreach ([$suspendedAgents, Property::where('publication', 'draft')->first()] as $hidden) {
            $this->getJson("/api/properties/{$hidden->slug}")->assertNotFound();
        }
    }

    public function test_filters(): void
    {
        $a = $this->make(['cat' => 'residential', 'area' => 'Masaki', 'tx' => 'sale', 'beds' => 5, 'baths' => 4, 'size' => 400, 'amenities' => ['Garden', 'Parking'], 'title' => 'Family Villa with Pool']);
        $b = $this->make(['cat' => 'apartments', 'area' => 'Oyster Bay', 'tx' => 'rent', 'beds' => 2, 'baths' => 1, 'size' => 90, 'amenities' => ['Parking'], 'availability' => 'reserved']);
        $c = $this->make(['cat' => 'land', 'area' => 'Kisemvule', 'beds' => null, 'baths' => null, 'land' => 25000, 'cur' => 'TZS', 'price' => 3_300_000_000]);

        $this->assertSame([$b->reference], $this->refs('tx=rent'));
        $this->assertSame([$c->reference], $this->refs('cat=land'));
        $this->assertSame([$c->reference], $this->refs('cat=Land'));
        $this->assertSame([$c->reference], $this->refs('region=Pwani'));
        $this->assertSame([$c->reference], $this->refs('city=Mkuranga'));
        $this->assertSame([$b->reference], $this->refs('area=Oyster%20Bay'));
        $this->assertSame([$a->reference], $this->refs('beds=3'));
        $this->assertSame([$a->reference], $this->refs('baths=2'));
        $this->assertSame([$c->reference, $a->reference], $this->refs('smin=300&sort=size-desc')); // land size counts when there's no building size
        $this->assertSame([$b->reference], $this->refs('smax=100'));
        $this->assertSame([$b->reference], $this->refs('status=Reserved'));
        $this->assertSame([$a->reference], $this->refs('am=Garden|Parking'));
        $this->assertEqualsCanonicalizing([$a->reference, $b->reference], $this->refs('am=parking'));
        $this->assertSame([$a->reference], $this->refs('q=villa%20pool'));
        $this->assertSame([$c->reference], $this->refs('q=kisemvule'));
        $this->assertSame([$b->reference], $this->refs('q='.$b->reference));
        $this->assertSame([], $this->refs('q=helicopter'));
        $this->getJson('/api/properties?q=helicopter')->assertJsonPath('meta.total', 0)->assertJsonPath('data', []);
    }

    public function test_price_limits_only_apply_within_the_chosen_currency(): void
    {
        $usd = $this->make(['cur' => 'USD', 'price' => 500_000]);
        $tzs = $this->make(['cur' => 'TZS', 'price' => 600_000_000]);
        $cheapTzs = $this->make(['cur' => 'TZS', 'price' => 400_000]);
        $onRequest = $this->make(['cur' => 'TZS', 'price' => null, 'opt' => 'on_request']);

        $this->assertEqualsCanonicalizing([$usd->reference, $tzs->reference, $cheapTzs->reference, $onRequest->reference], $this->refs('min=450000')); // no currency: no price limit
        $this->assertSame([$tzs->reference], $this->refs('cur=TZS&min=450000'));
        $this->assertSame([$cheapTzs->reference], $this->refs('cur=TZS&max=1000000'));
        $this->assertSame([$usd->reference], $this->refs('cur=USD&min=1&max=999999'));
        $this->assertEqualsCanonicalizing([$tzs->reference, $cheapTzs->reference, $onRequest->reference], $this->refs('cur=TZS'));
    }

    public function test_sorting(): void
    {
        $old = $this->make(['days_ago' => 30, 'cur' => 'USD', 'price' => 900, 'size' => 50]);
        $featured = $this->make(['days_ago' => 20, 'featured' => true, 'cur' => 'TZS', 'price' => 5_000_000, 'size' => 300]);
        $new = $this->make(['days_ago' => 1, 'cur' => 'TZS', 'price' => 1_000_000, 'size' => null, 'land' => 800]);
        $request = $this->make(['days_ago' => 5, 'cur' => 'USD', 'price' => null, 'opt' => 'on_request', 'size' => 10]);

        $this->assertSame([$featured->reference, $new->reference, $request->reference, $old->reference], $this->refs(''));
        $this->assertSame([$new->reference, $request->reference, $featured->reference, $old->reference], $this->refs('sort=newest'));
        // each currency together (TZS first), lowest first; price on request last
        $this->assertSame([$new->reference, $featured->reference, $old->reference, $request->reference], $this->refs('sort=price-asc'));
        $this->assertSame([$featured->reference, $new->reference, $old->reference, $request->reference], $this->refs('sort=price-desc'));
        $this->assertSame([$new->reference, $featured->reference, $old->reference, $request->reference], $this->refs('sort=size-desc'));
        $this->getJson('/api/properties?sort=price-asc')->assertJsonPath('meta.mixed_currency_price_sort', true);
        $this->getJson('/api/properties?sort=price-asc&cur=TZS')->assertJsonPath('meta.mixed_currency_price_sort', false);
        $this->getJson('/api/properties?sort=nonsense')->assertJsonPath('meta.sort', 'featured');
    }

    public function test_pagination_and_counts(): void
    {
        for ($i = 0; $i < 7; $i++) {
            $this->make();
        }
        $this->getJson('/api/properties?per_page=3&page=3')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta', ['total' => 7, 'page' => 3, 'per_page' => 3, 'last_page' => 3, 'from' => 7, 'to' => 7, 'sort' => 'featured', 'mixed_currency_price_sort' => false]);
        $this->getJson('/api/properties?per_page=500')->assertJsonPath('meta.per_page', 48);
        $this->getJson('/api/properties?page=9')->assertJsonCount(0, 'data')->assertJsonPath('meta.total', 7);
    }

    public function test_cards_show_the_price_as_entered_and_the_cover_photo(): void
    {
        $p = $this->make(['cur' => 'TZS', 'price' => 650_000_000, 'opt' => 'negotiable', 'short' => 'Spacious']);
        foreach ([1, 2] as $i) {
            $img = new PropertyImage(['alt' => 'Photo '.$i]);
            $img->forceFill(['path' => "properties/x/p{$i}-1600.webp", 'width' => 1600, 'height' => 1067, 'sort_order' => $i, 'is_cover' => $i === 2]);
            $p->images()->save($img);
        }
        $onRequest = $this->make(['price' => 5, 'opt' => 'on_request']);

        $card = collect($this->getJson('/api/properties')->json('data'))->firstWhere('reference', $p->reference);
        $this->assertSame(['amount' => 650000000, 'currency' => 'TZS', 'display' => ['code' => 'negotiable', 'label' => 'Negotiable'], 'on_request' => false, 'approx' => null], $card['price']); // no rate yet (B8)
        $this->assertSame('Photo 2', $card['cover']['alt']);
        $this->assertStringEndsWith('/uploads/properties/x/p2-800.webp', $card['cover']['url_800']);
        $this->assertSame(2, $card['photo_count']);
        $this->assertSame('Spacious', $card['short_description']);
        // "Price on request" never reveals the amount
        $this->assertNull(collect($this->getJson('/api/properties')->json('data'))->firstWhere('reference', $onRequest->reference)['price']['amount']);
    }

    public function test_cards_carry_up_to_10_photos_cover_first_for_the_card_carousel(): void
    {
        // B22, DEC-125
        $p = $this->make();
        foreach (range(1, 12) as $i) {
            $img = new PropertyImage(['alt' => 'Photo '.$i]);
            $img->forceFill(['path' => "properties/x/p{$i}-1600.webp", 'sort_order' => $i, 'is_cover' => $i === 5]);
            $p->images()->save($img);
        }
        $none = $this->make();

        $cards = collect($this->getJson('/api/properties')->assertOk()->json('data'));
        $photos = $cards->firstWhere('reference', $p->reference)['photos'];
        $this->assertSame(['Photo 5', 'Photo 1', 'Photo 2', 'Photo 3', 'Photo 4', 'Photo 6', 'Photo 7', 'Photo 8', 'Photo 9', 'Photo 10'], array_column($photos, 'alt'));
        $this->assertSame(['url_800', 'url_1600', 'alt'], array_keys($photos[0]));
        $this->assertStringEndsWith('/uploads/properties/x/p5-800.webp', $photos[0]['url_800']);
        $this->assertSame(12, $cards->firstWhere('reference', $p->reference)['photo_count']);
        $this->assertSame([], $cards->firstWhere('reference', $none->reference)['photos']);
    }

    public function test_one_listing_with_details_allowed_agent_fields_and_similar(): void
    {
        $agent = User::factory()->create(['email' => 'joy@example.test']);
        $agent->forceFill(['role' => 'agent', 'status' => 'active'])->save();
        $profile = new AgentProfile(['display_name' => 'Joy Agent', 'phone' => '+255 700 000 001', 'bio' => 'Bio']);
        $profile->slug = 'joy-agent';
        $agent->agentProfile()->save($profile);
        $agent->agentDisplay()->save(new AgentDisplaySetting);

        $p = $this->make(['agent' => $agent, 'amenities' => ['Garden'], 'cat' => 'residential', 'tx' => 'sale']);
        $sameCatTx = $this->make(['cat' => 'residential', 'tx' => 'sale']);
        $sameCat = $this->make(['cat' => 'residential', 'tx' => 'rent']);
        $other = $this->make(['cat' => 'land', 'tx' => 'rent', 'area' => 'Kisemvule', 'beds' => null, 'baths' => null, 'land' => 100]);
        $this->make(['cat' => 'residential', 'tx' => 'sale', 'availability' => 'sold']); // not suggested

        $res = $this->getJson("/api/properties/{$p->slug}")->assertOk()
            ->assertJsonPath('property.reference', $p->reference)
            ->assertJsonPath('property.amenities.0.name', 'Garden')
            ->assertJsonPath('property.highlights', ['Nice view'])
            ->assertJsonPath('property.agent.name', 'Joy Agent')
            ->assertJsonPath('property.agent.phone', null)   // hidden by default (DEC-086)
            ->assertJsonPath('property.agent.email', null);
        $this->assertSame([$sameCatTx->reference, $sameCat->reference, $other->reference], collect($res->json('similar'))->pluck('reference')->all());
        $this->getJson('/api/properties/no-such-listing')->assertNotFound();
    }

    public function test_compare_keeps_each_currency_and_the_order_asked(): void
    {
        $tzs = $this->make(['cur' => 'TZS', 'price' => 650_000_000]);
        $usd = $this->make(['cur' => 'USD', 'price' => 2000]);
        $draft = $this->make(['publication' => 'draft']);

        $res = $this->getJson("/api/properties/compare?refs={$usd->reference},".strtolower($tzs->reference).",{$draft->reference},MGR-9999")->assertOk();
        $this->assertSame([$usd->reference, $tzs->reference], collect($res->json('data'))->pluck('reference')->all());
        $this->assertSame([$draft->reference, 'MGR-9999'], $res->json('not_found'));
        $this->assertSame(['USD', 'TZS'], $res->json('currencies'));
        $this->assertSame(2000, $res->json('data.0.price.amount'));
        $this->getJson('/api/properties/compare')->assertStatus(422);
        $this->getJson('/api/properties/compare?refs=A,B,C,D,E')->assertStatus(422);
    }

    public function test_listings_by_reference_for_saved_and_recently_viewed(): void
    {
        $a = $this->make();
        $sold = $this->make(['availability' => 'sold']);
        $draft = $this->make(['publication' => 'draft']);

        $res = $this->getJson('/api/properties/by-refs?refs='.strtolower($sold->reference).",{$a->reference},{$draft->reference},MGR-9999")->assertOk();
        $this->assertSame([$sold->reference, $a->reference], collect($res->json('data'))->pluck('reference')->all()); // order kept, sold included
        $this->assertSame('sold', $res->json('data.0.availability'));
        $this->assertSame([$draft->reference, 'MGR-9999'], $res->json('not_found'));
        $this->getJson('/api/properties/by-refs')->assertOk()->assertJsonPath('data', []);
        $this->getJson('/api/properties/by-refs?refs='.implode(',', array_map(fn ($i) => "MGR-{$i}", range(1000, 1050))))->assertStatus(422);
    }

    public function test_filter_options_count_searchable_listings_only(): void
    {
        $this->make(['cat' => 'land', 'area' => 'Kisemvule', 'beds' => null, 'baths' => null, 'land' => 1, 'amenities' => ['Title deed'], 'cur' => 'TZS']);
        $this->make(['cat' => 'residential', 'area' => 'Masaki', 'tx' => 'rent', 'amenities' => ['Garden', 'Title deed']]);
        $this->make(['cat' => 'residential', 'availability' => 'sold']);
        $this->make(['cat' => 'residential', 'publication' => 'draft']);

        $res = $this->getJson('/api/property-filters')->assertOk()->assertJsonPath('total', 2);
        $cats = collect($res->json('categories'))->pluck('count', 'slug');
        $this->assertSame([1, 1, 0], [$cats['land'], $cats['residential'], $cats['offices']]);
        $amen = collect($res->json('amenities'))->pluck('count', 'name');
        $this->assertSame([2, 1, 0], [$amen['Title deed'], $amen['Garden'], $amen['Gym']]);
        $regions = collect($res->json('locations'))->keyBy('region');
        $this->assertSame(1, $regions['Pwani']['count']);
        $this->assertSame(1, $regions['Dar es Salaam']['count']);
        $this->assertSame(['sale' => 1, 'rent' => 1], collect($res->json('transactions'))->pluck('count', 'value')->all());
        $this->assertSame(['TZS' => 1, 'USD' => 1], collect($res->json('currencies'))->pluck('count', 'value')->all());
        $this->assertCount(5, $res->json('sorts'));
    }

    public function test_the_api_is_rate_limited(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->getJson('/api/property-filters')->assertOk();
        }
        $this->getJson('/api/property-filters')->assertStatus(429);
    }
}
