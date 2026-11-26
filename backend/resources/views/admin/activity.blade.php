@extends('admin.layout')
@section('title', 'Activity log')
@section('content')
<h1 class="h1">Activity log</h1>
<p class="muted">Who did what, and when (East Africa Time). Newest first.</p>
<form method="GET" class="filter-row" role="search" aria-label="Filter the activity log">
    <label class="visually-hidden" for="f-user">Person</label>
    <select id="f-user" name="user"><option value="">Everyone</option>@foreach ($people as $p)<option value="{{ $p->id }}" @selected(($filters['user'] ?? null) == $p->id)>{{ $p->name }}</option>@endforeach</select>
    <label class="visually-hidden" for="f-group">Type</label>
    <select id="f-group" name="group"><option value="">All types</option>@foreach (\App\Support\ActivityLabels::GROUPS as $k => $label)<option value="{{ $k }}" @selected(($filters['group'] ?? null) === $k)>{{ $label }}</option>@endforeach</select>
    <label for="f-from" class="small">From</label><input class="field" style="width:auto" type="date" id="f-from" name="from" value="{{ $filters['from'] ?? '' }}">
    <label for="f-to" class="small">to</label><input class="field" style="width:auto" type="date" id="f-to" name="to" value="{{ $filters['to'] ?? '' }}">
    <button class="btn btn-inline btn-sm" type="submit">Filter</button>
    @if (array_filter($filters))<a href="{{ route('admin.activity.index') }}" class="small">Clear</a>@endif
</form>
<div class="panel flush">
    @if ($entries->isEmpty())
        <p class="empty">Nothing matches these filters.</p>
    @else
        <table class="table stack">
            <thead><tr><th>When</th><th>Who</th><th>What</th><th>About</th></tr></thead>
            <tbody>
            @foreach ($entries as $e)
                <tr>
                    <td class="small"><time datetime="{{ $e->when->toIso8601String() }}">{{ $e->when->format('j M Y, H:i') }}</time></td>
                    <td>{{ $e->who }}</td>
                    <td>{{ $e->label }}</td>
                    <td>@if ($e->subject)@if ($e->subject['url'])<a href="{{ $e->subject['url'] }}">{{ $e->subject['text'] }}</a>@else{{ $e->subject['text'] }}@endif @else<span class="muted">—</span>@endif</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $entries->links('admin.pagination') }}
@endsection
