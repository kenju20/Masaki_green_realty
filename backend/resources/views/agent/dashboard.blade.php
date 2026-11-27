@extends('agent.layout')
@section('title', 'Dashboard')
@section('content')
<div class="head-row spread">
    <h1 class="h1">Welcome, {{ auth()->user()->name }}</h1>
    <a class="btn btn-inline btn-sm" href="{{ route('agent.listings.create') }}">Add a listing</a>
</div>

<h2 class="h2 section-gap">My listings</h2>
<div class="tiles">
    @foreach (\App\Models\Property::PUBLICATION as $key => $label)
        <a class="tile" href="{{ route('agent.listings.index') }}"><strong>{{ number_format($counts[$key] ?? 0) }}</strong><span>{{ $label }}</span></a>
    @endforeach
    <a class="tile {{ $newLeads > 0 ? 'attention' : '' }}" href="{{ route('agent.enquiries.index', ['status' => 'new']) }}"><strong>{{ $newLeads }}</strong><span>New leads</span></a>
    <a class="tile" href="{{ route('agent.enquiries.index', ['status' => 'pending_follow_up']) }}"><strong>{{ $followUps }}</strong><span>Leads to follow up</span></a>
</div>

@if ($sentBack->isNotEmpty())
    <section class="panel section-gap" aria-labelledby="sent-back-title">
        <h2 class="h2" id="sent-back-title">Sent back to you</h2>
        <p class="muted small">An admin asked for changes. Edit the listing, then send it for approval again.</p>
        <ul class="feed">
            @foreach ($sentBack as $l)
                <li><a href="{{ route('agent.listings.edit', $l) }}"><strong>{{ $l->reference }}</strong> · {{ $l->title() }}</a>
                    <div class="note small"><strong>Admin comment:</strong> {{ $l->review_comment }}</div></li>
            @endforeach
        </ul>
    </section>
@endif

<section class="panel section-gap" aria-labelledby="leads-title">
    <h2 class="h2" id="leads-title">Latest leads</h2>
    @if ($latestLeads->isEmpty())
        <p class="muted">No leads yet. Enquiries on your listings appear here.</p>
    @else
        <ul class="feed">
            @foreach ($latestLeads as $e)
                <li><time datetime="{{ $e->created_at->toIso8601String() }}">{{ $e->created_at->timezone(config('app.timezone'))->format('j M Y, H:i') }}</time>
                    <a href="{{ route('agent.enquiries.show', $e) }}"><strong>{{ $e->name }}</strong></a>
                    · {{ \App\Models\Enquiry::STATUSES[$e->status] ?? $e->status }}
                    @if ($e->property) · {{ $e->property->reference }}@endif</li>
            @endforeach
        </ul>
        <p class="small"><a href="{{ route('agent.enquiries.index') }}">All my leads →</a></p>
    @endif
</section>
@endsection
