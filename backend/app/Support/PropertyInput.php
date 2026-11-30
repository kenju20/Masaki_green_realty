<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validates the listing form (agents and admins, B5) and splits it into details,
 * English text, amenities and admin-only fields. Category-aware (Category::NOT_ALLOWED,
 * DEC-092); the price is required unless the display option hides it (Price on request).
 */
class PropertyInput
{
    public array $details = [];
    public array $text = [];
    public array $amenities = [];
    public array $admin = [];

    /** How the location is settled when the listing is saved (B21): ['use' => id] | ['reactivate' => id] | ['create' => values] */
    public array $locationPlan = [];

    public static function from(Request $request, bool $isAdmin, ?Property $current = null): self
    {
        $category = Category::find($request->input('category_id'));
        $option = PriceDisplayOption::find($request->input('price_display_option_id'));
        $notAllowed = $category?->notAllowed() ?? [];
        $required = $category?->required() ?? [];
        $priceHidden = $option && ! $option->shows_price;

        // Typed new location (B21, DEC-124): clean the three values before checking them
        $adding = self::cleanNewLocation($request);
        $user = $request->user();

        $field = function (string $name, array $rules) use ($notAllowed, $required) {
            if (in_array($name, $notAllowed, true)) {
                return ['prohibited'];
            }

            return [in_array($name, $required, true) ? 'required' : 'nullable', ...$rules];
        };

        $rules = [
            // Switched-off categories and locations can't be chosen, but a listing may keep its current one
            'category_id' => ['required', Rule::exists('categories', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $current?->category_id ?? 0))],
            // Agents may only choose reviewed locations or their own unreviewed ones (DEC-124)
            'location_id' => $adding ? ['nullable'] : ['required', Rule::exists('locations', 'id')->where(fn ($q) => $q
                ->where(fn ($w) => $w->where('is_active', true)->when(! $isAdmin, fn ($a) => $a->where(fn ($r) => $r->where('is_reviewed', true)->orWhere('created_by', $user?->id ?? 0))))
                ->orWhere('id', $current?->location_id ?? 0))],
            'new_location' => ['nullable', 'array'],
            'new_location.area' => ['nullable', 'string', 'max:'.Locations::MAX['area']],
            'new_location.city' => ['nullable', 'required_with:new_location.area', 'string', 'max:'.Locations::MAX['city']],
            'new_location.region' => ['nullable', 'required_with:new_location.area', 'string', 'max:'.Locations::MAX['region']],
            'new_location.reactivate' => ['nullable', 'boolean'],
            'transaction' => ['required', Rule::in(['sale', 'rent'])],
            'rent_term' => ['nullable', 'required_if:transaction,rent', Rule::in(['month', 'year'])],
            'price_display_option_id' => ['required', Rule::exists('price_display_options', 'id')->where('is_active', true)],
            'price' => [$priceHidden ? 'nullable' : 'required', 'numeric', 'min:0', 'max:9999999999999999'],
            'currency' => ['required', Rule::in(['TZS', 'USD'])],
            'bedrooms' => $field('bedrooms', ['integer', 'min:0', 'max:500']),
            'bathrooms' => $field('bathrooms', ['integer', 'min:0', 'max:500']),
            'size_m2' => $field('size_m2', ['numeric', 'min:0', 'max:9999999999']),
            'land_m2' => $field('land_m2', ['numeric', 'min:0', 'max:999999999999']),
            'floors' => $field('floors', ['string', 'max:40']),
            'availability' => ['required', Rule::in(array_keys(Property::AVAILABILITY))],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', Rule::exists('amenities', 'id')->where('is_active', true)],
            'title' => ['required', 'string', 'max:200'],
            'short_description' => ['nullable', 'string', 'max:400'],
            'description' => ['nullable', 'string', 'max:20000'],
            'highlights' => ['nullable', 'string', 'max:2000'],
        ];
        if ($isAdmin) {
            $rules += [
                'agent_id' => ['nullable', Rule::exists('users', 'id')->where('role', 'agent')],
                'featured' => ['nullable', 'boolean'],
                'meta_title' => ['nullable', 'string', 'max:160'],
                'meta_description' => ['nullable', 'string', 'max:320'],
            ];
        }

        $data = $request->validate($rules, [
            '*.prohibited' => 'This field does not apply to the chosen category.',
            'rent_term.required_if' => 'Choose per month or per year for a rental.',
            'price.required' => 'Enter a price, or choose "Price on request".',
            'location_id.required' => 'Choose a location, or add a new area.',
            'location_id.exists' => 'Choose a location from the list, or add a new area.',
            'new_location.city.required_with' => 'Enter the city for the new area.',
            'new_location.region.required_with' => 'Enter the region for the new area.',
        ]);

        $in = new self;
        $in->locationPlan = $adding
            ? self::planNewLocation($data['new_location'], $isAdmin, $request->boolean('new_location.reactivate'))
            : ['use' => (int) $data['location_id']];
        // A live listing can't move to an unreviewed location: it would show on the website (DEC-124)
        $chosen = isset($in->locationPlan['use']) ? Location::find($in->locationPlan['use']) : null;
        if ($current?->publication === 'published' && $isAdmin && $chosen && ! $chosen->is_reviewed && $chosen->id !== $current->location_id) {
            throw ValidationException::withMessages(['location_id' => "{$chosen->label()} is waiting for review. Approve it in Admin > Lists > Locations first, or choose another location."]);
        }

        foreach (Property::DETAIL_FIELDS as $f) {
            $in->details[$f] = in_array($f, $notAllowed, true) ? null : ($data[$f] ?? null);
        }
        $in->details['location_id'] = $in->locationPlan['use'] ?? $in->locationPlan['reactivate'] ?? null; // a new one is set by saveLocation()
        if ($in->details['transaction'] === 'sale') {
            $in->details['rent_term'] = null;
        }
        $in->text = [
            'title' => $data['title'],
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'highlights' => collect(preg_split('/\R/', $data['highlights'] ?? ''))->map(fn ($l) => trim($l))->filter()->values()->all() ?: null,
        ];
        $in->amenities = array_map('intval', $data['amenities'] ?? []);
        if ($isAdmin) {
            $in->admin = [
                'agent_id' => $data['agent_id'] ?? null,
                'featured' => (bool) ($data['featured'] ?? false),
                'meta_title' => $data['meta_title'] ?? null,
                'meta_description' => $data['meta_description'] ?? null,
            ];
        }

        return $in;
    }

    /** Clean new_location[area|city|region] in the request. @return bool whether a new area was typed */
    private static function cleanNewLocation(Request $request): bool
    {
        $typed = $request->input('new_location');
        if (! is_array($typed)) {
            return false;
        }
        foreach (['area', 'city', 'region'] as $k) {
            if (isset($typed[$k]) && is_string($typed[$k])) {
                $typed[$k] = Locations::clean($typed[$k]);
            }
        }
        $request->merge(['new_location' => $typed]);

        return is_string($typed['area'] ?? null) && $typed['area'] !== '';
    }

    /** Decide what saving will do with a typed area: reuse a match, switch one back on, or create it. */
    private static function planNewLocation(array $typed, bool $isAdmin, bool $reactivate): array
    {
        $match = Locations::findMatch($typed['area'], $typed['city'], $typed['region']);
        if (! $match) {
            return ['create' => ['area' => $typed['area'], 'city' => $typed['city'], 'region' => $typed['region']]];
        }
        if ($match->is_active) {
            return ['use' => $match->id];
        }
        if ($isAdmin && $reactivate) {
            return ['reactivate' => $match->id];
        }
        throw ValidationException::withMessages($isAdmin
            ? ['new_location.reactivate' => "{$match->area} is in the list but switched off. Switch it back on?"]
            : ['new_location.area' => "{$match->area} is in the list but switched off. Pick another area, or ask an admin to switch it back on."]);
    }

    /**
     * Settle the location before the listing is written (B21). Call inside the same database
     * transaction as the listing save, so a failed save leaves no new location behind.
     */
    public function saveLocation(User $user): void
    {
        if (isset($this->locationPlan['create'])) {
            $this->details['location_id'] = Locations::create($this->locationPlan['create'], $user)->id;
        } elseif (isset($this->locationPlan['reactivate'])) {
            $l = Location::findOrFail($this->locationPlan['reactivate']);
            $l->is_active = true;
            $l->save();
            ActivityLog::record($user, 'list.locations.updated', $l, ['label' => $l->label(), 'is_active' => true, 'from' => 'listing form']);
            $this->details['location_id'] = $l->id;
        }
    }

    /** Has anything other than availability changed compared with the saved listing? */
    public function changesMoreThanAvailability(Property $p): bool
    {
        foreach ($this->details as $f => $v) {
            if ($f === 'availability') {
                continue;
            }
            $old = $p->getAttribute($f);
            if (is_numeric($old) || is_numeric($v)) {
                if ((float) $old !== (float) $v || ($old === null) !== ($v === null)) {
                    return true;
                }
            } elseif ((string) $old !== (string) $v) {
                return true;
            }
        }
        $t = $p->text();
        foreach ($this->text as $f => $v) {
            if (($t?->$f ?? null) != $v) {
                return true;
            }
        }
        $current = $p->amenities->pluck('id')->sort()->values()->all();
        $new = collect($this->amenities)->sort()->values()->all();

        return $current != $new;
    }

    /** Write details, text and amenities to the listing (not its status). */
    public function applyTo(Property $p): void
    {
        $p->fill($this->details);
        if ($this->admin) {
            $p->agent_id = $this->admin['agent_id'];
            $p->featured = $this->admin['featured'];
            $p->meta_title = $this->admin['meta_title'];
            $p->meta_description = $this->admin['meta_description'];
        }
        $p->save();
        $p->translations()->updateOrCreate(['locale' => Property::LOCALE], $this->text);
        $p->amenities()->sync($this->amenities);
        $p->load('translations', 'location', 'amenities');
        $p->refreshSlug();
        $p->save();
    }

    public static function agentsForSelect(): \Illuminate\Support\Collection
    {
        return User::where('role', 'agent')->orderBy('name')->get(['id', 'name', 'status']);
    }
}
