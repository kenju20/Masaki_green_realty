@extends('admin.layout')
@section('title', 'Listings')
@section('content')
<div class="head-row spread">
    <h1 class="h1">Listings</h1>
    <a class="btn btn-inline" href="{{ route('admin.listings.create') }}">Add a listing</a>
</div>
<div class="tabs">
    @foreach (\App\Models\Property::PUBLICATION as $key => $label)
        <a href="{{ route('admin.listings.index', ['status' => $key]) }}" @class(['on' => $status === $key])>{{ $label }} <span class="count">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</div>
<form method="GET" class="search-row">
    <input type="hidden" name="status" value="{{ $status }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Search by reference or title" aria-label="Search listings">
    <button class="btn btn-line btn-inline" type="submit">Search</button>
</form>
<div class="panel flush">
    @if ($listings->isEmpty())
        <p class="empty">No listings here.</p>
    @else
        <table class="table">
            <thead><tr><th>Listing</th><th>Agent</th><th>Price</th><th>Status</th><th>Updated</th></tr></thead>
            <tbody>
            @foreach ($listings as $listing)
                <tr>
                    <td>
                        <a href="{{ route('admin.listings.edit', $listing) }}"><strong>{{ $listing->title() }}</strong></a>
                        <div class="muted small">{{ $listing->reference }} · {{ $listing->category?->name }} · {{ $listing->location?->area }}</div>
                    </td>
                    <td>{{ $listing->agent?->name ?? 'Company' }}@if ($listing->agent && ! $listing->agent->isActive()) <span class="badge badge-suspended">Suspended</span>@endif</td>
                    <td>{{ $listing->price !== null ? $listing->currency.' '.number_format((float) $listing->price) : 'On request' }}{{ $listing->transaction === 'rent' ? ' / '.$listing->rent_term : '' }}</td>
                    <td>@include('listings._status')</td>
                    <td>{{ $listing->updated_at->timezone(config('app.timezone'))->format('j M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $listings->links('admin.pagination') }}
@endsection
