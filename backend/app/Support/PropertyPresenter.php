<?php

namespace App\Support;

use App\Models\Property;
use App\Models\PropertyImage;

/** JSON shapes for the public listings API (B7), used by the React site from F17. */
class PropertyPresenter
{
    /** Relations needed for card() / detail(). */
    public const CARD_WITH = ['translations', 'category', 'location', 'priceOption', 'images'];

    /** Photos sent with each card for its photo carousel (B22, DEC-125). */
    public const CARD_PHOTOS = 10;

    public static function card(Property $p): array
    {
        $t = $p->text();
        $cover = $p->images->firstWhere('is_cover', true) ?? $p->images->first();

        return [
            'reference' => $p->reference,
            'slug' => $p->slug,
            'title' => $t?->title ?? $p->reference,
            'short_description' => $t?->short_description,
            // language of the text above: English when there's no translation yet (B9, DEC-107)
            'locale' => $t?->locale ?? Property::LOCALE,
            'category' => ['slug' => $p->category?->slug, 'name' => $p->category?->name],
            'transaction' => $p->transaction,
            'rent_term' => $p->rent_term,
            'price' => self::price($p),
            'bedrooms' => $p->bedrooms,
            'bathrooms' => $p->bathrooms,
            'size_m2' => $p->size_m2 !== null ? (float) $p->size_m2 : null,
            'land_m2' => $p->land_m2 !== null ? (float) $p->land_m2 : null,
            'location' => ['region' => $p->location?->region, 'city' => $p->location?->city, 'area' => $p->location?->area, 'slug' => $p->location?->slug],
            'availability' => $p->availability,
            'available' => in_array($p->availability, PublicListings::SEARCH_AVAILABILITY, true),
            'featured' => (bool) $p->featured,
            'published_at' => $p->published_at?->toIso8601String(),
            'cover' => $cover ? self::image($cover) : null,
            'photo_count' => $p->images->count(),
            // Card photo carousel (B22, DEC-125): up to 10 photos, cover first, then the listing's order
            'photos' => ($cover ? collect([$cover])->concat($p->images->reject(fn ($i) => $i->is($cover))) : collect())
                ->take(self::CARD_PHOTOS)
                ->map(fn (PropertyImage $i) => ['url_800' => $i->url(800), 'url_1600' => $i->url(1600), 'alt' => $i->alt])
                ->values()->all(),
        ];
    }

    public static function detail(Property $p): array
    {
        $t = $p->text();

        return self::card($p) + [
            'description' => $t?->description,
            'highlights' => $t?->highlights ?? [],
            'machine_translated' => (bool) $t?->is_machine_translated,
            'floors' => $p->floors,
            'amenities' => $p->amenities->sortBy('sort_order')->map(fn ($a) => ['slug' => $a->slug, 'name' => $a->name])->values()->all(),
            'images' => $p->images->map(fn ($i) => self::image($i))->values()->all(),
            'videos' => $p->videos->map(fn ($v) => ['url' => $v->url(), 'mime' => $v->mime, 'caption' => $v->caption])->values()->all(),
            // Company listings have no agent; otherwise only the details the admin allows (DEC-086)
            'agent' => $p->agent?->agentProfile?->publicData(),
            'seo' => ['title' => $p->meta_title, 'description' => $p->meta_description],
        ];
    }

    /**
     * Price exactly as entered: amount and currency are official (DEC-021). `amount` is null
     * when the display option hides it (Price on request). `approx` is the other currency at
     * the current rate, with its date (B8, DEC-050); listings are never compared on it (DEC-009).
     */
    public static function price(Property $p): array
    {
        $shows = $p->priceOption?->shows_price ?? true;

        return [
            'amount' => $shows && $p->price !== null ? (float) $p->price : null,
            'currency' => $p->currency,
            'display' => ['code' => $p->priceOption?->code, 'label' => $p->priceOption?->label],
            'on_request' => ! $shows || $p->price === null,
            'approx' => ExchangeRates::approx($p),
        ];
    }

    public static function image(PropertyImage $i): array
    {
        return [
            'url_800' => $i->url(800),
            'url_1600' => $i->url(1600),
            'width' => $i->width,
            'height' => $i->height,
            'alt' => $i->alt,
            'caption' => $i->caption,
            'is_cover' => (bool) $i->is_cover,
        ];
    }
}
