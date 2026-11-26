@extends('admin.layout')
@section('title', 'Exchange rate')
@section('content')
<h1 class="h1">Exchange rate</h1>
<p class="muted">Used for the approximate converted price shown next to each listing's official price (the price and currency the agent entered stay official). Read daily from the Bank of Tanzania once scheduled jobs are set up (B12); until then use "Update now".</p>
<div class="grid-2">
    <div class="panel">
        <h2 class="h2">Rate in use</h2>
        @if ($current)
            <p class="big-rate">USD 1 = TZS {{ number_format((float) $current->rate, 2) }}</p>
            <p class="muted small">{{ $current->source === 'bot' ? 'Bank of Tanzania average rate' : 'Entered by '.($current->enteredBy?->name ?? 'an admin') }} for {{ $current->rate_date->format('j M Y') }}@if ($current->rate_date->lt(now()->subDays(7)->startOfDay())) <span class="badge badge-rejected">Older than 7 days</span>@endif</p>
        @else
            <p class="empty">No rate yet: listings show only their official price.</p>
        @endif
        <form method="POST" action="{{ route('admin.exchange-rate.fetch') }}">@csrf
            <button class="btn" type="submit">Update now from the Bank of Tanzania</button>
        </form>
    </div>
    <div class="panel actions">
        <h2 class="h2">Enter a rate by hand</h2>
        <p class="muted small">Use if the Bank of Tanzania website can't be read. The newest date wins.</p>
        <form method="POST" action="{{ route('admin.exchange-rate.store') }}">@csrf
            <label for="rate">TZS per 1 USD</label>
            <input id="rate" name="rate" type="number" step="0.0001" min="{{ \App\Support\ExchangeRates::MIN_RATE }}" max="{{ \App\Support\ExchangeRates::MAX_RATE }}" required value="{{ old('rate') }}" class="field">
            <label for="rate_date">Rate date</label>
            <input id="rate_date" name="rate_date" type="date" required max="{{ now()->toDateString() }}" value="{{ old('rate_date', now()->toDateString()) }}" class="field">
            <button class="btn btn-line" type="submit">Save rate</button>
        </form>
    </div>
</div>
<div class="panel flush" style="margin-top:18px">
    <table class="table">
        <thead><tr><th>Rate date</th><th>TZS per USD</th><th>Source</th><th>Saved</th></tr></thead>
        <tbody>
        @forelse ($history as $r)
            <tr><td>{{ $r->rate_date->format('j M Y') }}</td><td>{{ number_format((float) $r->rate, 4) }}</td>
                <td>{{ $r->source === 'bot' ? 'Bank of Tanzania' : 'Manual ('.($r->enteredBy?->name ?? '—').')' }}</td>
                <td>{{ $r->updated_at?->timezone(config('app.timezone'))->format('j M Y, H:i') }}</td></tr>
        @empty
            <tr><td colspan="4" class="empty">No rates yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
