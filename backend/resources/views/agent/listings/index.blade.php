@extends('agent.layout')
@section('title', 'My listings')
@section('content')
<div class="head-row spread">
    <h1 class="h1">My listings</h1>
    <a class="btn btn-inline" href="{{ route('agent.listings.create') }}">Add a listing</a>
</div>
<p class="muted">Every listing is checked by an admin before it goes live. Changing only the availability (e.g. to Sold) updates a live listing at once; other changes send it back for approval.</p>
<div class="panel flush">
    @if ($listings->isEmpty())
        <p class="empty">You have no listings yet.</p>
    @else
        <table class="table">
            <thead><tr><th>Listing</th><th>Status</th><th>Availability</th><th>Updated</th></tr></thead>
            <tbody>
            @foreach ($listings as $listing)
                <tr>
                    <td>
                        <a href="{{ route('agent.listings.edit', $listing) }}"><strong>{{ $listing->title() }}</strong></a>
                        <div class="muted small">{{ $listing->reference }} · {{ $listing->category?->name }} · {{ $listing->location?->area }}</div>
                        @if ($listing->review_comment && $listing->publication === 'draft')
                            <div class="note small"><strong>Admin comment:</strong> {{ $listing->review_comment }}</div>
                        @endif
                    </td>
                    <td><span class="badge badge-{{ $listing->publication }}">{{ $listing->publicationLabel() }}</span></td>
                    <td>
                        @if ($listing->publication === 'archived')
                            {{ $listing->availabilityLabel() }}
                        @else
                            <form method="POST" action="{{ route('agent.listings.availability', $listing) }}" class="inline">@csrf
                                <select name="availability" aria-label="Availability of {{ $listing->reference }}" onchange="this.form.submit()">
                                    @foreach (\App\Models\Property::AVAILABILITY as $k => $label)<option value="{{ $k }}" @selected($listing->availability === $k)>{{ $label }}</option>@endforeach
                                </select>
                                <noscript><button type="submit">Save</button></noscript>
                            </form>
                        @endif
                    </td>
                    <td>{{ $listing->updated_at->timezone(config('app.timezone'))->format('j M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $listings->links('admin.pagination') }}
@endsection
