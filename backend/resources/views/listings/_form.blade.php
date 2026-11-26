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
        <label for="location_id">Location</label>
        <select id="location_id" name="location_id" required>
            <option value="">Choose…</option>
            @foreach ($locations as $l)<option value="{{ $l->id }}" @selected((int) $val('location_id') === $l->id)>{{ $l->label() }}</option>@endforeach
        </select>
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
<script>
(function () {
  var box = document.getElementById('listing-form'); if (!box) return;
  var notAllowed = JSON.parse(box.dataset.notAllowed), required = JSON.parse(box.dataset.required);
  var slugs = JSON.parse(box.dataset.categorySlugs), hiddenPrice = JSON.parse(box.dataset.hiddenPrice);
  function el(id) { return document.getElementById(id); }
  function toggle() {
    var slug = slugs[el('category_id').value] || '';
    var off = notAllowed[slug] || [], req = required[slug] || [];
    ['bedrooms', 'bathrooms', 'floors', 'size_m2', 'land_m2'].forEach(function (f) {
      var wrap = box.querySelector('[data-field="' + f + '"]'), input = el(f), hide = off.indexOf(f) !== -1;
      wrap.hidden = hide; if (hide) input.value = ''; input.required = req.indexOf(f) !== -1;
    });
    box.querySelector('[data-field="rent_term"]').hidden = el('transaction').value !== 'rent';
    el('rent_term').required = el('transaction').value === 'rent';
    var priceHidden = hiddenPrice.indexOf(parseInt(el('price_display_option_id').value, 10)) !== -1;
    el('price').required = !priceHidden;
  }
  ['category_id', 'transaction', 'price_display_option_id'].forEach(function (id) { el(id).addEventListener('change', toggle); });
  toggle();
})();
</script>
