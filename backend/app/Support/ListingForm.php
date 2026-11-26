<?php

namespace App\Support;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;

/** Choices for the listing form (B5), shared by the agent and admin pages. */
class ListingForm
{
    public static function data(Property $listing, bool $isAdmin): array
    {
        return [
            'listing' => $listing,
            'isAdmin' => $isAdmin,
            'categories' => Category::active()->get()->when($listing->category_id && ! $listing->category?->is_active, fn ($c) => $c->push($listing->category)),
            'locations' => Location::active()->get()->when($listing->location_id && ! $listing->location?->is_active, fn ($c) => $c->push($listing->location)),
            'priceOptions' => PriceDisplayOption::active()->get(),
            'amenityList' => Amenity::active()->get(),
            'agents' => $isAdmin ? PropertyInput::agentsForSelect() : collect(),
            'notAllowed' => Category::NOT_ALLOWED,
            'required' => Category::REQUIRED,
            'categorySlugs' => Category::pluck('slug', 'id'),
            'hiddenPriceOptions' => PriceDisplayOption::where('shows_price', false)->pluck('id'),
        ];
    }
}
