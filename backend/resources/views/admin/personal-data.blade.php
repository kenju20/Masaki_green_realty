@extends('admin.layout')
@section('title', 'Personal data')
@section('content')
<h1 class="h1">Personal data requests</h1>
<p class="muted">For requests under the Personal Data Protection Act (sent to {{ config('company.legal_email') ?: config('company.email') }}): find everything we hold about a visitor, download it for them, or delete it. Check who is asking before you send or delete anything.</p>
@error('q')<p class="alert alert-err">{{ $message }}</p>@enderror
@error('confirm')<p class="alert alert-err">{{ $message }}</p>@enderror

<form method="POST" action="{{ route('admin.personal-data.search') }}" class="panel filter-row" role="search">
    @csrf
    <label for="q">Email address or phone number</label>
    <input class="field" id="q" name="q" required maxlength="190" value="{{ $query }}" autocomplete="off" style="max-width:340px">
    <button class="btn btn-inline btn-sm" type="submit">Find</button>
</form>

@if ($found)
    @if (\App\Support\PersonalData::isEmpty($found))
        <p class="panel section-gap">Nothing found for <strong>{{ $query }}</strong>. Staff and agent accounts are not searched here.</p>
    @else
        <section class="panel section-gap" aria-labelledby="found-title">
            <h2 class="h2" id="found-title">Found for {{ $query }}</h2>
            <h3 class="h3">Client accounts ({{ $found['clients']->count() }})</h3>
            <ul class="feed">@forelse ($found['clients'] as $u)<li>{{ $u->name }} · {{ $u->email }}@if ($u->phone) · {{ $u->phone }}@endif · joined {{ $u->created_at?->format('j M Y') }}</li>@empty<li class="muted">None</li>@endforelse</ul>
            <h3 class="h3">Enquiries ({{ $found['enquiries']->count() }})</h3>
            <ul class="feed">@forelse ($found['enquiries'] as $e)<li><a href="{{ route('admin.enquiries.show', $e) }}">#{{ $e->id }}</a> · {{ $e->created_at->format('j M Y') }} · {{ $e->name }} · {{ $e->property?->reference ?? $e->type_label }} · {{ \App\Models\Enquiry::STATUSES[$e->status] ?? $e->status }} · {{ $e->notes->count() }} note(s)</li>@empty<li class="muted">None</li>@endforelse</ul>
            <h3 class="h3">Newsletter ({{ $found['newsletter']->count() }})</h3>
            <ul class="feed">@forelse ($found['newsletter'] as $s)<li>{{ $s->email }} · {{ $s->unsubscribed_at ? 'unsubscribed '.$s->unsubscribed_at->format('j M Y') : ($s->confirmed_at ? 'confirmed '.$s->confirmed_at->format('j M Y') : 'not confirmed') }}</li>@empty<li class="muted">None</li>@endforelse</ul>
            <h3 class="h3">Agent applications ({{ $found['applications']->count() }})</h3>
            <ul class="feed">@forelse ($found['applications'] as $a)<li>{{ $a->created_at->format('j M Y') }} · {{ $a->name }} · {{ ucfirst(str_replace('_', ' ', $a->status)) }}</li>@empty<li class="muted">None</li>@endforelse</ul>
        </section>

        <div class="grid-2 section-gap">
            <form method="POST" action="{{ route('admin.personal-data.export') }}" class="panel">
                @csrf <input type="hidden" name="q" value="{{ $query }}">
                <h2 class="h2">Download</h2>
                <p class="small">A file with everything listed above, including our team's notes on their enquiries, to send to the person who asked.</p>
                <button class="btn" type="submit">Download their data</button>
            </form>
            <form method="POST" action="{{ route('admin.personal-data.erase') }}" class="panel" data-confirm="Delete this person's data? This cannot be undone.">
                @csrf <input type="hidden" name="q" value="{{ $query }}">
                <h2 class="h2">Delete</h2>
                <p class="small">Client accounts are removed. Enquiries are kept for the counts in reports, but the name, email, phone, message and our notes are removed. Newsletter entries and agent applications (with their photo) are deleted. <strong>This cannot be undone.</strong></p>
                <label for="confirm">Type DELETE to confirm</label>
                <input class="field" id="confirm" name="confirm" required autocomplete="off" style="max-width:200px">
                <button class="btn btn-danger" type="submit">Delete their data</button>
            </form>
        </div>
    @endif
@endif
@endsection
