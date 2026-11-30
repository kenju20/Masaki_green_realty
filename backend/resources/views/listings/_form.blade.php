{{--
  Listing form (B5), shared by the agent and admin pages. Fields that don't apply to the
  chosen category are hidden by the small script below; the server checks the same rules
  (Category::NOT_ALLOWED, DEC-092) and they work without JavaScript too.
--}}
@php
    $t = $listing->exists ? $listing->text() : null;
    $val = fn ($f, $default = null) => old($f, $listing->$f ?? $default);
    $chosenAmenities = collect(old('amenities', $listing->exists ? $listing->amenities->pluck('id')->all() : []))->map(fn ($v) => (int) $v)->all();
@endphp
<div class="form-grid" id="listing-form"
     data-not-allowed='@json($notAllowed)' data-required='@json($required)'
     data-category-slugs='@json($categorySlugs)' data-hidden-price='@json($hiddenPriceOptions)'>
    <fieldset class="panel">
        <legend class="h2">Basics</legend>
        <label for="title">Title</label>
        <input id="title" name="title" type="text" maxlength="200" required value="{{ old('title', $t?->title) }}" placeholder="e.g. 5-Bedroom All En-Suite House">
        <div class="row-3">
            <div>
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" required>
                    <option value="">Choose…</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) $val('category_id') === $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="transaction">For</label>
                <select id="transaction" name="transaction" required>
                    <option value="sale" @selected($val('transaction') === 'sale')>Sale</option>
                    <option value="rent" @selected($val('transaction') === 'rent')>Rent</option>
                </select>
            </div>
            <div data-field="rent_term">
                <label for="rent_term">Rent per</label>
                <select id="rent_term" name="rent_term">
                    <option value="">—</option>
                    <option value="month" @selected($val('rent_term') === 'month')>Month</option>
                    <option value="year" @selected($val('rent_term') === 'year')>Year</option>
                </select>
            </div>
        </div>
        {{--
          Location (B21, DEC-124). This plain list works without JavaScript; public/js/staff.js turns it
          into a type-to-search box. A new area is only created when the listing is saved.
        --}}
        @php
            $newLoc = old('new_location', []);
            $addingNew = is_array($newLoc) && filled($newLoc['area'] ?? null);
        @endphp
        <div class="loc-field" id="loc-field" data-search-url="{{ $locationSearchUrl }}" data-show-unreviewed="{{ $isAdmin ? '1' : '0' }}">
            <label for="location_id" id="location_label">Location</label>
            <select id="location_id" name="location_id">
                <option value="">Choose…</option>
                @foreach ($locations as $l)<option value="{{ $l->id }}" @selected(! $addingNew && (int) $val('location_id') === $l->id)>{{ $l->label() }}{{ $l->is_reviewed ? '' : ' (unreviewed)' }}</option>@endforeach
            </select>
            <div class="loc-new" id="loc-new" data-adding="{{ $addingNew ? '1' : '0' }}">
                <p class="loc-new-title small"><strong>Not in the list? Add a new area</strong></p>
                <div class="row-3">
                    <div class="loc-new-area">
                        <label for="new_location_area">New area</label>
                        <input id="new_location_area" name="new_location[area]" type="text" maxlength="120" value="{{ $newLoc['area'] ?? '' }}" placeholder="e.g. Kigamboni">
                    </div>
                    <div>
                        <label for="new_location_city">City</label>
                        <input id="new_location_city" name="new_location[city]" type="text" maxlength="80" list="loc-cities" value="{{ $newLoc['city'] ?? 'Dar es Salaam' }}">
                    </div>
                    <div>
                        <label for="new_location_region">Region</label>
                        <input id="new_location_region" name="new_location[region]" type="text" maxlength="80" list="loc-regions" value="{{ $newLoc['region'] ?? 'Dar es Salaam' }}">
                    </div>
                </div>
                @if ($isAdmin && ($errors->has('new_location.reactivate') || ($newLoc['reactivate'] ?? false)))
                    <label class="check"><input type="checkbox" name="new_location[reactivate]" value="1" @checked($newLoc['reactivate'] ?? false)> Switch it back on and use it</label>
                @endif
                <p class="muted small">{{ $isAdmin ? 'A new area is added to the list when you save, and goes live at once.' : 'A new area is added when you save. An admin reviews it before the listing is published.' }}</p>
                <datalist id="loc-cities">@foreach ($placeNames['cities'] as $c)<option value="{{ $c }}"></option>@endforeach</datalist>
                <datalist id="loc-regions">@foreach ($placeNames['regions'] as $r)<option value="{{ $r }}"></option>@endforeach</datalist>
            </div>
        </div>
        <label for="availability">Availability</label>
        <select id="availability" name="availability" required>
            @foreach (\App\Models\Property::AVAILABILITY as $k => $label)<option value="{{ $k }}" @selected($val('availability') === $k)>{{ $label }}</option>@endforeach
        </select>
    </fieldset>

    <fieldset class="panel">
        <legend class="h2">Price</legend>
        <div class="row-3">
            <div>
                <label for="price_display_option_id">Price display</label>
                <select id="price_display_option_id" name="price_display_option_id" required>
                    @foreach ($priceOptions as $o)<option value="{{ $o->id }}" @selected((int) $val('price_display_option_id', $priceOptions->first()?->id) === $o->id)>{{ $o->label }}</option>@endforeach
                </select>
            </div>
            <div data-field="price">
                <label for="price">Price</label>
                <input id="price" name="price" type="number" min="0" step="0.01" value="{{ $val('price') !== null ? rtrim(rtrim((string) $val('price'), '0'), '.') : '' }}">
            </div>
            <div>
                <label for="currency">Currency</label>
                <select id="currency" name="currency" required>
                    <option value="TZS" @selected($val('currency') === 'TZS')>TZS</option>
                    <option value="USD" @selected($val('currency') === 'USD')>USD</option>
                </select>
            </div>
        </div>
        <p class="muted small">The price and currency you enter are the official ones.</p>
    </fieldset>

    <fieldset class="panel">
        <legend class="h2">Size and rooms</legend>
        <div class="row-3">
            <div data-field="bedrooms"><label for="bedrooms">Bedrooms</label><input id="bedrooms" name="bedrooms" type="number" min="0" max="500" value="{{ $val('bedrooms') }}"></div>
            <div data-field="bathrooms"><label for="bathrooms">Bathrooms</label><input id="bathrooms" name="bathrooms" type="number" min="0" max="500" value="{{ $val('bathrooms') }}"></div>
            <div data-field="floors"><label for="floors">Floors</label><input id="floors" name="floors" type="text" maxlength="40" value="{{ $val('floors') }}" placeholder="e.g. 2 storeys"></div>
            <div data-field="size_m2"><label for="size_m2">Building size (m²)</label><input id="size_m2" name="size_m2" type="number" min="0" step="0.01" value="{{ $val('size_m2') !== null ? rtrim(rtrim((string) $val('size_m2'), '0'), '.') : '' }}"></div>
            <div data-field="land_m2"><label for="land_m2">Land size (m²)</label><input id="land_m2" name="land_m2" type="number" min="0" step="0.01" value="{{ $val('land_m2') !== null ? rtrim(rtrim((string) $val('land_m2'), '0'), '.') : '' }}"></div>
        </div>
    </fieldset>

    <fieldset class="panel">
        <legend class="h2">Description</legend>
        <label for="short_description">Short description</label>
        <input id="short_description" name="short_description" type="text" maxlength="400" value="{{ old('short_description', $t?->short_description) }}">
        <label for="description">Full description</label>
        <textarea id="description" name="description" rows="7" maxlength="20000">{{ old('description', $t?->description) }}</textarea>
        <label for="highlights">Highlights (one per line)</label>
        <textarea id="highlights" name="highlights" rows="4" maxlength="2000">{{ old('highlights', implode("\n", $t?->highlights ?? [])) }}</textarea>
        <label>Amenities</label>
        <div class="checks">
            @foreach ($amenityList as $a)
                <label class="check"><input type="checkbox" name="amenities[]" value="{{ $a->id }}" @checked(in_array($a->id, $chosenAmenities, true))> {{ $a->name }}</label>
            @endforeach
        </div>
    </fieldset>

    @if ($isAdmin)
        <fieldset class="panel">
            <legend class="h2">Admin</legend>
            <label for="agent_id">Agent</label>
            <select id="agent_id" name="agent_id">
                <option value="">Company listing (no agent)</option>
                @foreach ($agents as $ag)<option value="{{ $ag->id }}" @selected((int) $val('agent_id') === $ag->id)>{{ $ag->name }}{{ $ag->status === 'suspended' ? ' (suspended)' : '' }}</option>@endforeach
            </select>
            <label class="check"><input type="hidden" name="featured" value="0"><input type="checkbox" name="featured" value="1" @checked((bool) $val('featured'))> Featured on the home page</label>
            <label for="meta_title">Search engine title</label>
            <input id="meta_title" name="meta_title" type="text" maxlength="160" value="{{ $val('meta_title') }}">
            <label for="meta_description">Search engine description</label>
            <textarea id="meta_description" name="meta_description" rows="2" maxlength="320">{{ $val('meta_description') }}</textarea>
        </fieldset>
    @endif
</div>
{{-- show/hide rules for the fields: public/js/staff.js (B18) --}}
