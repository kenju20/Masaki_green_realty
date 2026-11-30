<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Models\Property;
use App\Support\ExchangeRates;
use App\Support\PropertyPresenter;
use App\Support\PublicListings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Public listings API (B7): search, one listing, comparison, filter options. Read-only. */
class PropertyController extends Controller
{
    public const MAX_COMPARE = 4;

    public function index(Request $request): JsonResponse
    {
        $sort = array_key_exists((string) $request->query('sort'), PublicListings::SORTS) ? $request->query('sort') : 'featured';
        $perPage = min(48, max(1, (int) ($request->query('per_page') ?: 12)));
        $base = PublicListings::filter(PublicListings::searchable(), $request);

        // Tell the site when a price sort mixes currencies (shown separately, never compared, DEC-009)
        $mixed = str_starts_with($sort, 'price') && ! $request->query('cur')
            && (clone $base)->distinct()->count('properties.currency') > 1;

        $page = PublicListings::sort($base->with(PropertyPresenter::CARD_WITH)->select('properties.*'), $sort)
            ->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => collect($page->items())->map(fn ($p) => PropertyPresenter::card($p))->all(),
            'meta' => [
                'total' => $page->total(),
                'page' => $page->currentPage(),
                'per_page' => $page->perPage(),
                'last_page' => $page->lastPage(),
                'from' => $page->firstItem(),
                'to' => $page->lastItem(),
                'sort' => $sort,
                'mixed_currency_price_sort' => $mixed,
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $p = Property::public()->where('slug', $slug)
            ->with([...PropertyPresenter::CARD_WITH, 'amenities', 'videos', 'agent.agentProfile.user.agentDisplay'])->first();
        if (! $p) {
            // Archived or deleted after being published: "gone", with similar listings (B14, DEC-116)
            $old = Property::withTrashed()->where('slug', $slug)->whereNotNull('published_at')
                ->where(fn ($q) => $q->where('publication', 'archived')->orWhereNotNull('deleted_at'))->first();
            abort_unless($old, 404, 'This property is not available.');

            return response()->json([
                'message' => 'This property is no longer listed.',
                'gone' => true,
                'similar' => PublicListings::similar($old)->map(fn ($x) => PropertyPresenter::card($x))->all(),
            ], 410);
        }

        return response()->json([
            'property' => PropertyPresenter::detail($p),
            'similar' => PublicListings::similar($p)->map(fn ($x) => PropertyPresenter::card($x))->all(),
        ]);
    }

    public const MAX_BY_REFS = 50;

    /**
     * Listings by reference, in the order asked (F17): the site's Saved list and "recently
     * viewed". Up to 50; public listings only, any availability (a sold one shows as sold).
     */
    public function byRefs(Request $request): JsonResponse
    {
        $refs = collect(explode(',', (string) $request->query('refs')))->map(fn ($r) => strtoupper(trim($r)))->filter()->unique()->values();
        abort_if($refs->count() > self::MAX_BY_REFS, 422, 'Ask for up to '.self::MAX_BY_REFS.' references at a time.');
        $found = $refs->isEmpty() ? collect() : Property::public()->whereIn('reference', $refs)->with(PropertyPresenter::CARD_WITH)->get()->keyBy('reference');

        return response()->json([
            'data' => $refs->filter(fn ($r) => $found->has($r))->map(fn ($r) => PropertyPresenter::card($found[$r]))->values(),
            'not_found' => $refs->reject(fn ($r) => $found->has($r))->values(),
        ]);
    }

    /** Up to 4 listings side by side; each price keeps its own currency (DEC-009). */
    public function compare(Request $request): JsonResponse
    {
        $refs = collect(explode(',', (string) $request->query('refs')))->map(fn ($r) => strtoupper(trim($r)))->filter()->unique()->values();
        abort_if($refs->isEmpty(), 422, 'Give up to '.self::MAX_COMPARE.' references, e.g. ?refs=MGR-0001,MGR-0002');
        abort_if($refs->count() > self::MAX_COMPARE, 422, 'You can compare up to '.self::MAX_COMPARE.' properties.');

        $found = Property::public()->whereIn('reference', $refs)->with([...PropertyPresenter::CARD_WITH, 'amenities'])->get()->keyBy('reference');
        $items = $refs->filter(fn ($r) => $found->has($r))->map(function ($r) use ($found) {
            $p = $found[$r];

            return PropertyPresenter::card($p) + [
                'floors' => $p->floors,
                'amenities' => $p->amenities->pluck('name')->values()->all(),
                'highlights' => $p->text()?->highlights ?? [],
            ];
        })->values();

        return response()->json([
            'data' => $items,
            'not_found' => $refs->reject(fn ($r) => $found->has($r))->values(),
            'currencies' => $items->pluck('price.currency')->unique()->values(),
        ]);
    }

    /** Choices for the filter menus, with how many listings in search have each. */
    public function filters(): JsonResponse
    {
        $ids = PublicListings::searchable()->pluck('properties.id');
        $props = Property::whereIn('id', $ids)->with('amenities:id')->get(['id', 'category_id', 'location_id', 'transaction', 'currency', 'availability']);

        $byCategory = $props->countBy('category_id');
        $byLocation = $props->countBy('location_id');
        $byAmenity = $props->flatMap(fn ($p) => $p->amenities->pluck('id'))->countBy();

        // Only reviewed locations: an agent's new area appears once an admin has reviewed it (B21, DEC-124)
        $locations = Location::active()->where('is_reviewed', true)->get()->groupBy('region')->map(fn ($inRegion, $region) => [
            'region' => $region,
            'count' => $inRegion->sum(fn ($l) => $byLocation[$l->id] ?? 0),
            'cities' => $inRegion->groupBy('city')->map(fn ($inCity, $city) => [
                'city' => $city,
                'count' => $inCity->sum(fn ($l) => $byLocation[$l->id] ?? 0),
                'areas' => $inCity->map(fn ($l) => ['area' => $l->area, 'slug' => $l->slug, 'count' => $byLocation[$l->id] ?? 0])->values(),
            ])->values(),
        ])->values();

        return response()->json([
            'total' => $props->count(),
            'transactions' => collect(['sale' => 'For sale', 'rent' => 'For rent'])->map(fn ($l, $k) => ['value' => $k, 'label' => $l, 'count' => $props->where('transaction', $k)->count()])->values(),
            'categories' => Category::active()->get()->map(fn ($c) => ['slug' => $c->slug, 'name' => $c->name, 'icon' => $c->icon, 'count' => $byCategory[$c->id] ?? 0]),
            'locations' => $locations,
            'amenities' => Amenity::active()->get()->map(fn ($a) => ['slug' => $a->slug, 'name' => $a->name, 'count' => $byAmenity[$a->id] ?? 0]),
            'currencies' => collect(['TZS', 'USD'])->map(fn ($c) => ['value' => $c, 'count' => $props->where('currency', $c)->count()]),
            'availability' => collect(PublicListings::SEARCH_AVAILABILITY)->map(fn ($a) => ['value' => $a, 'label' => Property::AVAILABILITY[$a], 'count' => $props->where('availability', $a)->count()]),
            'sorts' => collect(PublicListings::SORTS)->map(fn ($l, $k) => ['value' => $k, 'label' => $l])->values(),
        ]);
    }

    /** The rate used for approximate prices (B8), for the site's currency note (F19). */
    public function exchangeRate(): JsonResponse
    {
        $r = ExchangeRates::current();

        return response()->json(['rate' => $r ? [
            'base' => 'USD',
            'quote' => 'TZS',
            'rate' => (float) $r->rate,
            'rate_date' => $r->rate_date->toDateString(),
            'source' => $r->source,
            'source_label' => $r->source === 'bot' ? 'Bank of Tanzania' : 'Masaki Green Realty',
        ] : null]);
    }
}
