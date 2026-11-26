@extends('admin.layout')
@section('title', $listing->exists ? 'Edit '.$listing->reference : 'Add a listing')
@section('content')
<p><a href="{{ route('admin.listings.index', ['status' => $listing->publication ?? 'pending_review']) }}">← Listings</a></p>
<div class="head-row">
    <h1 class="h1">{{ $listing->exists ? $listing->title() : 'Add a listing' }}</h1>
    @if ($listing->exists)@include('listings._status')@endif
</div>
@if ($listing->exists)
    <p class="muted small">
        {{ $listing->reference }} · Web address: /property/{{ $listing->slug }}{{ $listing->published_at ? ' (fixed)' : ' (follows the title until first published)' }}
        · Created by {{ $listing->creator?->name ?? '—' }}
        @if ($listing->approved_at) · Last approved by {{ $listing->approver?->name ?? '—' }} on {{ $listing->approved_at->timezone(config('app.timezone'))->format('j M Y') }}@endif
    </p>
@endif
<div class="grid-2 wide-left">
    <form method="POST" action="{{ $listing->exists ? route('admin.listings.update', $listing) : route('admin.listings.store') }}">
        @csrf
        @if ($listing->exists) @method('PUT') @endif
        @include('listings._form')
        <div class="form-actions"><button class="btn btn-inline" type="submit">{{ $listing->exists ? 'Save changes' : 'Save draft' }}</button></div>
    </form>
    @if (! $listing->exists)<p class="muted">Save the listing first, then add photos and videos.</p>@endif
    @if ($listing->exists)
        <aside class="panel actions sticky">
            <h2 class="h2">Approval</h2>
            @if ($listing->review_comment)<p class="note small"><strong>Comment sent:</strong> {{ $listing->review_comment }}</p>@endif
            @php $allowed = \App\Http\Controllers\Admin\ListingController::ALLOWED; @endphp
            @can('approve-listings')
                @if (in_array($listing->publication, $allowed['approve'], true))
                    <form method="POST" action="{{ route('admin.listings.approve', $listing) }}">@csrf
                        <button class="btn" type="submit">{{ $listing->publication === 'archived' ? 'Publish again' : ($listing->publication === 'draft' ? 'Publish now' : 'Approve and publish') }}</button>
                    </form>
                @endif
                @if (in_array($listing->publication, $allowed['send_back'], true))
                    <form method="POST" action="{{ route('admin.listings.send-back', $listing) }}">@csrf
                        <label for="comment">Send back with a comment</label>
                        <textarea id="comment" name="comment" rows="3" required maxlength="2000" placeholder="What should the agent change?"></textarea>
                        <button class="btn btn-line" type="submit">Send back</button>
                    </form>
                @endif
                @if (in_array($listing->publication, $allowed['archive'], true))
                    <form method="POST" action="{{ route('admin.listings.archive', $listing) }}">@csrf
                        <button class="btn btn-line" type="submit">Archive (hide from the site)</button>
                    </form>
                @endif
            @endcan
            @can('delete-permanently')
                <form method="POST" action="{{ route('admin.listings.destroy', $listing) }}" onsubmit="return confirm('Delete {{ $listing->reference }}? It disappears from every list.')">@csrf @method('DELETE')
                    <button class="btn btn-danger" type="submit">Delete listing</button>
                    <p class="muted small">Super admin only.</p>
                </form>
            @endcan
            @include('admin._seo-check', ['seo' => \App\Support\Seo\SeoCheck::property($listing)])
        </aside>
    @endif
</div>
@if ($listing->exists)
    <div class="media-wrap">@include('listings._media', ['area' => 'admin'])</div>
@endif
@endsection
