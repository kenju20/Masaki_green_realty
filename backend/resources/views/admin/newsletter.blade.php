@extends('admin.layout')
@section('title', 'Newsletter')
@section('content')
<div class="head-row spread">
    <h1 class="h1">Newsletter</h1>
    <a class="btn btn-line btn-inline btn-sm" href="{{ route('admin.newsletter.export') }}">Download CSV of subscribers</a>
</div>
<p class="muted small">People who signed up on the website and confirmed by email (DEC-109). The CSV lists subscribed people only, each with their own unsubscribe link: put it in every newsletter you send.</p>
<div class="tabs">
    <a href="{{ route('admin.newsletter.index') }}" @class(['on' => ! $status])>All</a>
    <a href="{{ route('admin.newsletter.index', ['status' => 'active']) }}" @class(['on' => $status === 'active'])>Subscribed <span class="count">{{ $counts['active'] }}</span></a>
    <a href="{{ route('admin.newsletter.index', ['status' => 'waiting']) }}" @class(['on' => $status === 'waiting'])>Waiting for confirmation <span class="count">{{ $counts['waiting'] }}</span></a>
    <a href="{{ route('admin.newsletter.index', ['status' => 'unsubscribed']) }}" @class(['on' => $status === 'unsubscribed'])>Unsubscribed <span class="count">{{ $counts['unsubscribed'] }}</span></a>
</div>
<div class="panel flush">
    @if ($subscribers->isEmpty())
        <p class="empty">No one here yet.</p>
    @else
        <table class="table">
            <thead><tr><th>Email</th><th>Status</th><th>Signed up from</th><th>Agreed</th><th>Confirmed</th></tr></thead>
            <tbody>
            @foreach ($subscribers as $s)
                <tr>
                    <td>{{ $s->email }}</td>
                    <td><span @class(['badge', 'badge-lead-converted' => $s->status() === 'active', 'badge-lead-pending_follow_up' => $s->status() === 'waiting', 'badge-lead-closed' => $s->status() === 'unsubscribed'])>{{ $s->statusLabel() }}</span></td>
                    <td class="small">{{ ['home' => 'Home page', 'footer' => 'Footer'][$s->source] ?? '—' }}</td>
                    <td class="small">{{ $s->consent_at->timezone(config('app.timezone'))->format('j M Y, H:i') }}</td>
                    <td class="small">{{ $s->confirmed_at?->timezone(config('app.timezone'))->format('j M Y, H:i') ?? '—' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $subscribers->links('admin.pagination') }}
@endsection
