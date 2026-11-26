@extends('admin.layout')
@section('title', $cfg['title'])
@section('content')
<h1 class="h1">Lists</h1>
<div class="tabs">
    @foreach ($lists as $key => $l)<a href="{{ route('admin.lists.index', $key) }}" @class(['on' => $list === $key])>{{ $l['title'] }}</a>@endforeach
</div>
<p class="muted">Switch an item off to stop it being chosen for new {{ $list === 'insight-categories' ? 'articles' : 'listings' }}. Items are never deleted, so existing {{ $list === 'insight-categories' ? 'articles' : 'listings' }} keep them.@if ($list === 'price-display') The label is shown next to the price on the website (e.g. "Negotiable"); "Fixed", "From" and "Price on request" show the price as fixed, "From …" or no amount.@endif</p>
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
<div class="panel flush">
    <table class="table">
        <thead><tr>@if ($list === 'locations')<th>Region</th><th>City</th><th>Area</th>@elseif ($list === 'price-display')<th>Label</th><th>Price shown</th>@else<th>Name</th>@endif<th>Order</th><th>On</th><th></th></tr></thead>
        <tbody>
        @foreach ($items as $item)
            <tr @class(['off' => ! $item->is_active])>
                <form method="POST" action="{{ route('admin.lists.update', [$list, $item->id]) }}" id="f{{ $item->id }}">@csrf @method('PUT')</form>
                @if ($list === 'locations')
                    <td><input form="f{{ $item->id }}" name="region" value="{{ $item->region }}" required maxlength="80" aria-label="Region"></td>
                    <td><input form="f{{ $item->id }}" name="city" value="{{ $item->city }}" required maxlength="80" aria-label="City"></td>
                    <td><input form="f{{ $item->id }}" name="area" value="{{ $item->area }}" required maxlength="120" aria-label="Area"></td>
                @elseif ($list === 'price-display')
                    <td><input form="f{{ $item->id }}" name="label" value="{{ $item->label }}" required maxlength="80" aria-label="Label"></td>
                    <td>{{ $item->shows_price ? 'Yes' : 'No (price hidden)' }}</td>
                @else
                    <td><input form="f{{ $item->id }}" name="name" value="{{ $item->name }}" required maxlength="80" aria-label="Name"></td>
                @endif
                <td><input form="f{{ $item->id }}" name="sort_order" type="number" min="0" max="9999" value="{{ $item->sort_order }}" class="narrow" aria-label="Order"></td>
                <td><input form="f{{ $item->id }}" type="checkbox" name="is_active" value="1" @checked($item->is_active) aria-label="Switched on"></td>
                <td><button form="f{{ $item->id }}" class="btn btn-line btn-inline btn-sm" type="submit">Save</button></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
