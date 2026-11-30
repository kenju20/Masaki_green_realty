<?php

namespace App\Support;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;

/** Choices for the listing form (B5), shared by the agent and admin pages. */
class ListingForm
{
    public static function data(Property $listing, bool $isAdmin): array
    {
        /** @var User $user */
        $user = request()->user();
        // Without JavaScript the plain list is used; agents see reviewed locations plus their own (B21, DEC-124)
        $locations = Location::choosableBy($user)->orderBy('region')->orderBy('city')->orderBy('area')->get();
        if ($listing->location_id && ! $locations->contains('id', $listing->location_id) && $listing->location) {
            $locations->push($listing->location);
        }

        return [
            'listing' => $listing,
            'isAdmin' => $isAdmin,
            'categories' => Category::active()->get()->when($listing->category_id && ! $listing->category?->is_active, fn ($c) => $c->push($listing->category)),
            'locations' => $locations,
            'placeNames' => Locations::placeNames(),
            'locationSearchUrl' => route($isAdmin ? 'admin.locations.search' : 'agent.locations.search'),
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
