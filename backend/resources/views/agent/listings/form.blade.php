@extends('agent.layout')
@section('title', $listing->exists ? 'Edit '.$listing->reference : 'Add a listing')
@section('content')
<p><a href="{{ route('agent.listings.index') }}">← My listings</a></p>
<div class="head-row">
    <h1 class="h1">{{ $listing->exists ? $listing->title() : 'Add a listing' }}</h1>
    @if ($listing->exists)@include('listings._status')@endif
</div>
@if ($listing->exists)
    <p class="muted small">{{ $listing->reference }} · Web address: /property/{{ $listing->slug }}{{ $listing->published_at ? ' (fixed)' : ' (follows the title until first published)' }}</p>
@endif
@if ($listing->review_comment && $listing->publication === 'draft')
    <div class="alert alert-warn"><strong>Sent back by an admin:</strong> {{ $listing->review_comment }}</div>
@endif
@if ($listing->publication === 'published')
    <div class="alert alert-info">This listing is live. Changing only the availability updates it at once. Any other change hides it until an admin approves it again.</div>
@elseif ($listing->publication === 'pending_review')
    <div class="alert alert-info">Waiting for an admin to approve. You can still make changes.</div>
@endif
@if ($listing->publication === 'archived')
    <div class="alert alert-info">This listing is archived and can't be edited. Contact an admin.</div>
@else
    <form method="POST" action="{{ $listing->exists ? route('agent.listings.update', $listing) : route('agent.listings.store') }}">
        @csrf
        @if ($listing->exists) @method('PUT') @endif
        @include('listings._form')
        <div class="form-actions">
            <button class="btn btn-line btn-inline" type="submit" name="action" value="save">{{ $listing->exists ? 'Save changes' : 'Save draft' }}</button>
            @if (! $listing->exists || $listing->publication === 'draft')
                <button class="btn btn-inline" type="submit" name="action" value="submit">Save and send for approval</button>
            @endif
        </div>
    </form>
    @if ($listing->exists)
        @include('listings._media', ['area' => 'agent'])
    @else
        <p class="muted">Save the listing first, then add photos and videos.</p>
    @endif
@endif
@endsection
