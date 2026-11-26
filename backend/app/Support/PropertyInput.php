<?php

namespace App\Support;

use App\Models\Category;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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

    public static function from(Request $request, bool $isAdmin, ?Property $current = null): self
    {
        $category = Category::find($request->input('category_id'));
        $option = PriceDisplayOption::find($request->input('price_display_option_id'));
        $notAllowed = $category?->notAllowed() ?? [];
        $required = $category?->required() ?? [];
        $priceHidden = $option && ! $option->shows_price;

        $field = function (string $name, array $rules) use ($notAllowed, $required) {
            if (in_array($name, $notAllowed, true)) {
                return ['prohibited'];
            }

            return [in_array($name, $required, true) ? 'required' : 'nullable', ...$rules];
        };

        $rules = [
            // Switched-off categories and locations can't be chosen, but a listing may keep its current one
            'category_id' => ['required', Rule::exists('categories', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $current?->category_id ?? 0))],
            'location_id' => ['required', Rule::exists('locations', 'id')->where(fn ($q) => $q->where('is_active', true)->orWhere('id', $current?->location_id ?? 0))],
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
        ]);

        $in = new self;
        foreach (Property::DETAIL_FIELDS as $f) {
            $in->details[$f] = in_array($f, $notAllowed, true) ? null : ($data[$f] ?? null);
        }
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
