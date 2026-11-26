<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ExchangeRate;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;
use App\Support\ExchangeRates;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/** Exchange rate (B8; DEC-020, DEC-021, DEC-050, DEC-096). */
class ExchangeRateTest extends TestCase
{
    use RefreshDatabase;

    /** The Bank of Tanzania table layout (bot.go.tz/ExchangeRate/excRates, 26 Nov 2026). */
    private function botPage(string $usdRow = '<td>40</td><td>USD</td><td>2664.8416</td><td>2691.49</td><td>2678.1658</td><td>26-Nov-26</td>'): string
    {
        return '<html><body><h2>Viwango vya Kubadilisha Fedha</h2><table class="table">'
            .'<thead><tr><th>S/NO</th><th>Sarafu</th><th>Kununua</th><th>Kuuza</th><th>Wastani</th><th>Tarehe ya biashara</th></tr></thead><tbody>'
            .'<tr><td>39</td><td>UGX</td><td>0.7154</td><td>0.7219</td><td>0.7187</td><td>26-Nov-26</td></tr>'
            ."<tr>{$usdRow}</tr>"
            .'<tr><td>41</td><td>ZAR</td><td>146.12</td><td>147.53</td><td>146.82</td><td>26-Nov-26</td></tr>'
            .'</tbody></table></body></html>';
    }

    protected function setUp(): void
    {
        parent::setUp();
        ExchangeRates::forget();
        $this->travelTo(now()->setDate(2026, 11, 26)->setTime(10, 0));
    }

    private function superAdmin(string $role = 'super_admin'): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'status' => 'active'])->save();

        return $u;
    }

    public function test_the_usd_average_rate_and_date_are_read_from_the_bot_table(): void
    {
        $r = ExchangeRates::parse($this->botPage());
        $this->assertSame(2678.1658, $r['rate']);
        $this->assertSame('2026-11-26', $r['date']->toDateString());

        // without an average column value, the middle of buying and selling is used
        $r = ExchangeRates::parse($this->botPage('<td>40</td><td> usd </td><td>2,660.00</td><td>2,700.00</td><td>&nbsp;</td><td>25-Nov-26</td>'));
        $this->assertSame(2680.0, $r['rate']);
        $this->assertSame('2026-11-25', $r['date']->toDateString());
    }

    public function test_misread_pages_are_refused(): void
    {
        $bad = [
            '<p>Maintenance</p>' => 'No USD rate found',
            $this->botPage('<td>40</td><td>USD</td><td>2.66</td><td>2.69</td><td>2.67</td><td>26-Nov-26</td>') => 'outside the sensible range',
            $this->botPage('<td>40</td><td>USD</td><td>x</td><td>y</td><td>z</td><td>26-Nov-26</td>') => 'no usable rate',
            $this->botPage('<td>40</td><td>USD</td><td>2664</td><td>2691</td><td>2678</td><td>tomorrowish</td>') => 'trading date',
            $this->botPage('<td>40</td><td>USD</td><td>2664</td><td>2691</td><td>2678</td><td>30-Dec-26</td>') => 'in the future',
        ];
        foreach ($bad as $html => $message) {
            try {
                ExchangeRates::parse($html);
                $this->fail("Expected a refusal: {$message}");
            } catch (RuntimeException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
            }
        }
    }

    public function test_fetching_saves_one_bot_rate_per_trading_date(): void
    {
        Http::fake(['bot.go.tz/*' => Http::response($this->botPage())]);
        $this->artisan('rates:fetch')->assertSuccessful()->expectsOutputToContain('2,678.1658');
        $this->artisan('rates:fetch')->assertSuccessful();
        $this->assertSame(1, ExchangeRate::count());
        $r = ExchangeRate::sole();
        $this->assertSame(['bot', '2026-11-26', 'USD', 'TZS'], [$r->source, $r->rate_date->toDateString(), $r->base, $r->quote]);
        $this->assertNotNull($r->fetched_at);
    }

    public function test_a_failed_fetch_keeps_the_last_good_rate(): void
    {
        ExchangeRates::saveManual(2650, '2026-11-25', $this->superAdmin());
        Http::fakeSequence('bot.go.tz/*')->push('Service unavailable', 503)->push('<p>new layout</p>');
        $this->artisan('rates:fetch')->assertFailed();
        $this->artisan('rates:fetch')->assertFailed();
        $this->assertSame(2650.0, (float) ExchangeRates::current()->rate);
        $this->assertSame(1, ExchangeRate::count());
    }

    public function test_the_newest_date_wins_and_a_later_entry_wins_on_the_same_date(): void
    {
        $admin = $this->superAdmin();
        ExchangeRates::saveManual(2600, '2026-11-20', $admin);
        Http::fake(['bot.go.tz/*' => Http::response($this->botPage())]);
        ExchangeRates::fetchFromBot();
        $this->assertSame(2678.1658, (float) ExchangeRates::current()->rate);
        ExchangeRates::saveManual(2700, '2026-11-26', $admin); // same date, entered later
        $this->assertSame([2700.0, 'manual'], [(float) ExchangeRates::current()->rate, ExchangeRates::current()->source]);
    }

    private function listing(string $currency, ?float $price, string $option = 'fixed'): Property
    {
        $this->seed([CategorySeeder::class, LocationSeeder::class, PriceDisplayOptionSeeder::class]);
        $p = Property::createWith([
            'category_id' => Category::where('slug', 'residential')->value('id'), 'location_id' => Location::where('area', 'Masaki')->value('id'),
            'transaction' => 'sale', 'price' => $price, 'currency' => $currency, 'availability' => 'available',
            'price_display_option_id' => PriceDisplayOption::where('code', $option)->value('id'),
        ], ['title' => 'Villa'], [], null, $this->superAdmin('admin'), 'published');
        $p->forceFill(['published_at' => now()])->save();

        return $p;
    }

    public function test_the_api_adds_an_approximate_price_in_the_other_currency_with_the_rate_date(): void
    {
        $usd = $this->listing('USD', 68524);
        $this->getJson("/api/properties/{$usd->slug}")->assertJsonPath('property.price.approx', null); // no rate yet

        ExchangeRates::saveManual(2678.1658, '2026-11-26', $this->superAdmin());
        $price = $this->getJson("/api/properties/{$usd->slug}")->assertOk()->json('property.price');
        $this->assertSame(68524, $price['amount']);  // official price unchanged
        $this->assertSame('USD', $price['currency']);
        $this->assertSame(['amount' => 183519000, 'currency' => 'TZS', 'rate' => 2678.1658, 'rate_date' => '2026-11-26', 'source' => 'manual'], $price['approx']); // rounded to 1,000

    }

    public function test_tzs_listings_get_an_approximate_usd_price_and_price_on_request_gets_none(): void
    {
        $tzs = $this->listing('TZS', 650_000_000);
        ExchangeRates::saveManual(2678.1658, '2026-11-26', $this->superAdmin());
        $this->assertSame(['amount' => 242703, 'currency' => 'USD'], array_slice($this->getJson("/api/properties/{$tzs->slug}")->json('property.price.approx'), 0, 2));

        $tzs->forceFill(['price_display_option_id' => PriceDisplayOption::where('code', 'on_request')->value('id')])->save();
        $this->getJson("/api/properties/{$tzs->slug}")->assertJsonPath('property.price.approx', null);
        $this->getJson('/api/exchange-rate')->assertOk()->assertJsonPath('rate.rate', 2678.1658)->assertJsonPath('rate.rate_date', '2026-11-26')->assertJsonPath('rate.source_label', 'Masaki Green Realty');
    }

    public function test_the_super_admin_page_updates_and_enters_rates(): void
    {
        $super = $this->superAdmin();
        $this->actingAs($super)->get('/admin/exchange-rate')->assertOk()->assertSee('No rate yet');

        Http::fakeSequence('bot.go.tz/*')->push($this->botPage())->push('down', 500);
        $this->post('/admin/exchange-rate/fetch')->assertRedirect()->assertSessionHas('status');
        $this->get('/admin/exchange-rate')->assertSee('USD 1 = TZS 2,678.17')->assertSee('Bank of Tanzania average rate');
        $this->assertDatabaseHas('activity_log', ['action' => 'exchange_rate.fetched', 'user_id' => $super->id]);

        $this->post('/admin/exchange-rate/fetch')->assertSessionHasErrors('fetch'); // second answer: error 500
        $this->assertDatabaseHas('activity_log', ['action' => 'exchange_rate.fetch_failed']);

        $this->post('/admin/exchange-rate', ['rate' => '26.8', 'rate_date' => '2026-11-26'])->assertSessionHasErrors('rate');
        $this->post('/admin/exchange-rate', ['rate' => '2690', 'rate_date' => '2026-12-01'])->assertSessionHasErrors('rate_date');
        $this->post('/admin/exchange-rate', ['rate' => '2690.5', 'rate_date' => '2026-11-26'])->assertRedirect();
        $this->assertSame(2690.5, (float) ExchangeRates::current()->rate);
        $this->assertSame($super->id, ExchangeRate::latest('id')->first()->entered_by);
        $this->assertDatabaseHas('activity_log', ['action' => 'exchange_rate.entered']);
    }

    public function test_only_the_super_admin_manages_the_rate(): void
    {
        foreach (['admin', 'agent', 'client'] as $role) {
            $this->actingAs($this->superAdmin($role))->get('/admin/exchange-rate')->assertForbidden();
            $this->post('/admin/exchange-rate', ['rate' => 2690, 'rate_date' => '2026-11-26'])->assertForbidden();
        }
        $this->assertSame(0, ExchangeRate::count());
    }
}
