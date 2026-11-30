@extends('admin.layout')
@section('title', $cfg['title'])
@section('content')
<h1 class="h1">Lists</h1>
<div class="tabs">
    @foreach ($lists as $key => $l)<a href="{{ route('admin.lists.index', $key) }}" @class(['on' => $list === $key])>{{ $l['title'] }}</a>@endforeach
</div>
<p class="muted">Switch an item off to stop it being chosen for new {{ $list === 'insight-categories' ? 'articles' : 'listings' }}. Items are never deleted, so existing {{ $list === 'insight-categories' ? 'articles' : 'listings' }} keep them.@if ($list === 'price-display') The label is shown next to the price on the website (e.g. "Negotiable"); "Fixed", "From" and "Price on request" show the price as fixed, "From …" or no amount.@endif</p>
@if ($list === 'locations')
    {{-- B21, DEC-124: locations agents typed in on the listing form wait here until an admin approves, renames or merges them --}}
    <div class="tabs tabs-sub" aria-label="Show">
        <a href="{{ route('admin.lists.index', 'locations') }}" @class(['on' => ! $review])>All locations</a>
        <a href="{{ route('admin.lists.index', ['locations', 'show' => 'review']) }}" @class(['on' => $review])>Needs review ({{ $reviewCount }})</a>
    </div>
    @if ($review)
        <p class="muted">Agents added these on the listing form. <strong>Approve</strong> keeps the name as typed; change the name and press <strong>Save</strong> to rename and approve; <strong>Merge into…</strong> moves its listings to another location and removes it. A listing with an unreviewed location can't be published until the location is reviewed.</p>
    @endif
@endif
@unless ($list === 'locations' && $review)
<div class="panel">
    <h2 class="h2">Add {{ $cfg['one'] }}</h2>
    <form method="POST" action="{{ route('admin.lists.store', $list) }}" class="add-row">@csrf
        @if ($list === 'price-display')
            <input name="label" placeholder="Label shown with the price (e.g. Open to offers)" required maxlength="80" aria-label="Label" value="{{ old('label') }}">
            <label class="check inline-check"><input type="hidden" name="shows_price" value="0"><input type="checkbox" name="shows_price" value="1" checked> Show the price</label>
        @elseif ($list === 'locations')
            <input name="region" placeholder="Region (e.g. Dar es Salaam)" required maxlength="80" aria-label="Region" value="{{ old('region') }}">
            <input name="city" placeholder="City or district" required maxlength="80" aria-label="City" value="{{ old('city') }}">
            <input name="area" placeholder="Area (e.g. Masaki)" required maxlength="120" aria-label="Area" value="{{ old('area') }}">
        @else
            <input name="name" placeholder="Name" required maxlength="80" aria-label="Name" value="{{ old('name') }}">
        @endif
        <input name="sort_order" type="number" min="0" max="9999" placeholder="Order" aria-label="Order" class="narrow">
        <button class="btn btn-inline" type="submit">Add</button>
    </form>
</div>
@endunless
<div class="panel flush">
    <table class="table">
        <thead><tr>@if ($list === 'locations')<th>Region</th><th>City</th><th>Area</th><th>Added by</th><th>Listings</th>@elseif ($list === 'price-display')<th>Label</th><th>Price shown</th>@else<th>Name</th>@endif<th>Order</th><th>On</th><th></th></tr></thead>
        <tbody>
        @foreach ($items as $item)
            <tr @class(['off' => ! $item->is_active])>
                <form method="POST" action="{{ route('admin.lists.update', [$list, $item->id]) }}" id="f{{ $item->id }}">@csrf @method('PUT')</form>
                @if ($list === 'locations')
                    <td><input form="f{{ $item->id }}" name="region" value="{{ $item->region }}" required maxlength="80" aria-label="Region"></td>
                    <td><input form="f{{ $item->id }}" name="city" value="{{ $item->city }}" required maxlength="80" aria-label="City"></td>
                    <td><input form="f{{ $item->id }}" name="area" value="{{ $item->area }}" required maxlength="120" aria-label="Area">
                        @unless ($item->is_reviewed)<span class="badge badge-unreviewed">Unreviewed</span>@endunless</td>
                    <td class="small">{{ $item->creator?->name ?? ($item->created_by ? 'Removed user' : '—') }}@if ($item->created_by)<br><span class="muted">{{ $item->created_at?->timezone(config('app.timezone'))->format('j M Y') }}</span>@endif</td>
                    <td class="small">{{ $item->properties_count }}
                        @if (! $item->is_reviewed && isset($usedBy[$item->id]))<br>@foreach ($usedBy[$item->id] as $p)<a href="{{ route('admin.listings.edit', $p->id) }}">{{ $p->reference }}</a>{{ $loop->last ? '' : ', ' }}@endforeach @endif</td>
                @elseif ($list === 'price-display')
                    <td><input form="f{{ $item->id }}" name="label" value="{{ $item->label }}" required maxlength="80" aria-label="Label"></td>
                    <td>{{ $item->shows_price ? 'Yes' : 'No (price hidden)' }}</td>
                @else
                    <td><input form="f{{ $item->id }}" name="name" value="{{ $item->name }}" required maxlength="80" aria-label="Name"></td>
                @endif
                <td><input form="f{{ $item->id }}" name="sort_order" type="number" min="0" max="9999" value="{{ $item->sort_order }}" class="narrow" aria-label="Order"></td>
                <td><input form="f{{ $item->id }}" type="checkbox" name="is_active" value="1" @checked($item->is_active) aria-label="Switched on"></td>
                <td class="row-actions">
                    <button form="f{{ $item->id }}" class="btn btn-line btn-inline btn-sm" type="submit">{{ $list === 'locations' && ! $item->is_reviewed ? 'Save (rename and approve)' : 'Save' }}</button>
                    @if ($list === 'locations')
                        @unless ($item->is_reviewed)
                            <form method="POST" action="{{ route('admin.lists.locations.approve', $item->id) }}">@csrf
                                <button class="btn btn-inline btn-sm" type="submit">Approve</button>
                            </form>
                        @endunless
                        <details class="merge">
                            <summary>Merge into…</summary>
                            <form method="POST" action="{{ route('admin.lists.locations.merge', $item->id) }}"
                                  data-confirm="Move every listing from {{ $item->label() }} to the chosen location and remove {{ $item->area }}?">@csrf
                                <label for="into{{ $item->id }}" class="sr-only">Merge {{ $item->label() }} into</label>
                                <select id="into{{ $item->id }}" name="into" required>
                                    <option value="">Choose a location…</option>
                                    @foreach ($mergeTargets as $t)@if ($t->id !== $item->id)<option value="{{ $t->id }}">{{ $t->label() }}{{ $t->is_active ? '' : ' (switched off)' }}</option>@endif @endforeach
                                </select>
                                <button class="btn btn-line btn-inline btn-sm" type="submit">Merge</button>
                            </form>
                        </details>
                    @endif
                </td>
            </tr>
        @endforeach
        @if ($items->isEmpty())<tr><td colspan="9" class="muted">{{ $list === 'locations' && $review ? 'Nothing waiting for review.' : 'Nothing here yet.' }}</td></tr>@endif
        </tbody>
    </table>
</div>
@endsection
