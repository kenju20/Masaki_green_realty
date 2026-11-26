<?php

namespace App\Support;

use App\Models\Property;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Public listing search (B7, DEC-008, DEC-009). Starts from Property::public() (published,
 * not deleted, agent not suspended). Search shows Available and Reserved listings, as the
 * current site does; a Sold/Rented/Unavailable listing still opens by its address.
 * Filter names match the React Properties page so F17 can switch over directly.
 */
class PublicListings
{
    public const SEARCH_AVAILABILITY = ['available', 'reserved'];

    public const SORTS = ['featured' => 'Featured first', 'newest' => 'Newest first', 'price-asc' => 'Price: low to high', 'price-desc' => 'Price: high to low', 'size-desc' => 'Size: largest first'];

    /** Listings that appear in search results (before filters). */
    public static function searchable(): Builder
    {
        return Property::public()->whereIn('properties.availability', self::SEARCH_AVAILABILITY);
    }

    /** Apply the search filters from the request. */
    public static function filter(Builder $q, Request $r): Builder
    {
        $list = fn (string $key) => collect(preg_split('/[|,]/', (string) $r->query($key)))->map(fn ($v) => trim($v))->filter()->values();

        if (in_array($r->query('tx'), ['sale', 'rent'], true)) {
            $q->where('properties.transaction', $r->query('tx'));
        }
        if ($cat = trim((string) $r->query('cat'))) {
            $q->whereHas('category', fn ($c) => $c->where('slug', $cat)->orWhere('name', $cat));
        }
        foreach (['region', 'city', 'area'] as $level) {
            if ($v = trim((string) $r->query($level))) {
                $q->whereHas('location', fn ($l) => $l->where($level, $v));
            }
        }
        $cur = in_array($r->query('cur'), ['TZS', 'USD'], true) ? $r->query('cur') : null;
        if ($cur) {
            $q->where('properties.currency', $cur);
            // Price limits only apply within one currency: TZS and USD are never compared (DEC-009)
            $min = is_numeric($r->query('min')) ? (float) $r->query('min') : null;
            $max = is_numeric($r->query('max')) ? (float) $r->query('max') : null;
            if ($min !== null || $max !== null) {
                $q->whereNotNull('properties.price')
                    ->where(fn ($w) => $w->whereNull('properties.price_display_option_id')
                        ->orWhereHas('priceOption', fn ($o) => $o->where('shows_price', true)));
                $min !== null && $q->where('properties.price', '>=', $min);
                $max !== null && $q->where('properties.price', '<=', $max);
            }
        }
        foreach (['beds' => 'bedrooms', 'baths' => 'bathrooms'] as $param => $col) {
            if (ctype_digit((string) $r->query($param))) {
                $q->where("properties.{$col}", '>=', (int) $r->query($param));
            }
        }
        $size = 'COALESCE(properties.size_m2, properties.land_m2, 0)';
        // "? + 0" keeps the comparison numeric on every database (bound values arrive as text)
        is_numeric($r->query('smin')) && $q->whereRaw("{$size} >= (? + 0)", [(float) $r->query('smin')]);
        is_numeric($r->query('smax')) && $q->whereRaw("{$size} <= (? + 0)", [(float) $r->query('smax')]);

        $status = strtolower((string) $r->query('status'));
        if (in_array($status, self::SEARCH_AVAILABILITY, true)) {
            $q->where('properties.availability', $status);
        }
        foreach ($list('am') as $amenity) { // every chosen amenity must be present
            $q->whereHas('amenities', fn ($a) => $a->where('slug', $amenity)->orWhere('name', $amenity));
        }
        foreach (preg_split('/\s+/', trim((string) $r->query('q'))) as $word) {
            if ($word === '' || mb_strlen($word) > 60) {
                continue;
            }
            $like = '%'.addcslashes($word, '%_\\').'%';
            $q->where(fn ($w) => $w->where('properties.reference', 'like', $like)
                ->orWhereHas('translations', fn ($t) => $t->where('title', 'like', $like)->orWhere('short_description', 'like', $like)->orWhere('highlights', 'like', $like))
                ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like))
                ->orWhereHas('location', fn ($l) => $l->where('area', 'like', $like)->orWhere('city', 'like', $like)->orWhere('region', 'like', $like))
                ->orWhereHas('amenities', fn ($a) => $a->where('name', 'like', $like)));
        }

        return $q;
    }

    /** Sort as the current site does; price sorts keep each currency together, "on request" last. */
    public static function sort(Builder $q, string $sort): Builder
    {
        $priced = 'CASE WHEN properties.price IS NOT NULL AND COALESCE((SELECT shows_price FROM price_display_options o WHERE o.id = properties.price_display_option_id), 1) = 1 THEN 0 ELSE 1 END';
        $currency = "CASE properties.currency WHEN 'TZS' THEN 0 ELSE 1 END";

        return match ($sort) {
            'newest' => $q->orderByDesc('properties.published_at')->orderByDesc('properties.id'),
            'price-asc' => $q->orderByRaw($priced)->orderByRaw($currency)->orderBy('properties.price')->orderByDesc('properties.id'),
            'price-desc' => $q->orderByRaw($priced)->orderByRaw($currency)->orderByDesc('properties.price')->orderByDesc('properties.id'),
            'size-desc' => $q->orderByRaw('COALESCE(properties.size_m2, properties.land_m2, 0) DESC')->orderByDesc('properties.id'),
            default => $q->orderByDesc('properties.featured')->orderByDesc('properties.published_at')->orderByDesc('properties.id'),
        };
    }

    /** Similar listings, scored like the current site: category 3, sale/rent 2, region 1. */
    public static function similar(Property $p, int $n = 3)
    {
        $region = $p->location?->region;

        return self::searchable()->with(PropertyPresenter::CARD_WITH)->where('properties.id', '!=', $p->id)->get()
            ->sortByDesc(fn ($x) => [($x->category_id === $p->category_id ? 3 : 0) + ($x->transaction === $p->transaction ? 2 : 0) + ($x->location?->region === $region ? 1 : 0), (int) $x->featured, $x->published_at?->getTimestamp() ?? 0])
            ->take($n)->values();
    }
}
