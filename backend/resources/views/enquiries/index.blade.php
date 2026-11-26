@extends($area.'.layout')
@php($isAdmin = $area === 'admin')
@section('title', $isAdmin ? 'Enquiries' : 'My leads')
@section('content')
<div class="head-row spread">
    <h1 class="h1">{{ $isAdmin ? 'Enquiries' : 'My leads' }}</h1>
    @if ($isAdmin)
        <a class="btn btn-line btn-inline btn-sm" href="{{ route('admin.enquiries.export', array_filter($filters)) }}">Download CSV</a>
    @endif
</div>
@unless ($isAdmin)
    <p class="muted small">Enquiries about your listings and leads assigned to you. The office follows up with the visitor's contact details.</p>
@endunless
<div class="tabs">
    <a href="{{ route($area.'.enquiries.index', array_filter([...$filters, 'status' => null])) }}" @class(['on' => ! $filters['status']])>All <span class="count">{{ $total }}</span></a>
    @foreach (\App\Models\Enquiry::STATUSES as $key => $label)
        <a href="{{ route($area.'.enquiries.index', array_filter([...$filters, 'status' => $key])) }}" @class(['on' => $filters['status'] === $key])>{{ $label }} <span class="count">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</div>
<form method="GET" class="filter-row">
    @if ($filters['status'])<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif
    <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="{{ $isAdmin ? 'Name, email, phone, message or reference' : 'Name, message or reference' }}" aria-label="Search enquiries">
    @if ($isAdmin)
        <select name="route" aria-label="Mailbox">
            <option value="">All mailboxes</option>
            @foreach (\App\Models\Enquiry::MAILBOXES as $key => $box)
                <option value="{{ $key }}" @selected($filters['route'] === $key)>{{ $box }}</option>
            @endforeach
        </select>
        <select name="agent" aria-label="Agent">
            <option value="">All agents</option>
            @foreach ($agents as $a)
                <option value="{{ $a->id }}" @selected($filters['agent'] === $a->id)>{{ $a->name }}</option>
            @endforeach
        </select>
    @endif
    <button class="btn btn-line btn-inline" type="submit">Filter</button>
    @if (array_filter([...$filters, 'status' => null]))<a class="small" href="{{ route($area.'.enquiries.index', array_filter(['status' => $filters['status']])) }}">Clear</a>@endif
</form>
<div class="panel flush">
    @if ($enquiries->isEmpty())
        <p class="empty">No enquiries here.</p>
    @else
        <table class="table">
            <thead><tr><th>From</th><th>About</th>@if ($isAdmin)<th>Mailbox</th>@endif<th>Assigned</th><th>Status</th><th>Received</th></tr></thead>
            <tbody>
            @foreach ($enquiries as $e)
                <tr @class(['unread' => $e->status === 'new'])>
                    <td><a href="{{ route($area.'.enquiries.show', $e) }}"><strong>{{ $e->name }}</strong></a>
                        <div class="muted small clip">{{ \Illuminate\Support\Str::limit($e->message, 70) }}</div></td>
                    <td>@if ($e->property){{ $e->property->reference }}<div class="muted small">{{ $e->agent?->name ?? 'Company listing' }}</div>@else{{ $e->type_label }}@endif</td>
                    @if ($isAdmin)<td class="small">{{ \Illuminate\Support\Str::before($e->mailbox(), '@') }}@</td>@endif
                    <td class="small">{{ $e->assignee?->name ?? '—' }}</td>
                    <td><span class="badge badge-lead-{{ $e->status }}">{{ $e->statusLabel() }}</span></td>
                    <td class="small">{{ $e->created_at->timezone(config('app.timezone'))->format('j M Y, H:i') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $enquiries->links('admin.pagination') }}
@endsection
