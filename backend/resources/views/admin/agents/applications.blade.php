@extends('admin.layout')
@section('title', 'Agent applications')
@section('content')
<h1 class="h1">Agent applications</h1>
@php
    $tabs = ['open' => 'Open'] + \App\Models\AgentApplication::LABELS;
    $open = collect(\App\Models\AgentApplication::OPEN)->sum(fn ($s) => $counts[$s] ?? 0);
@endphp
<div class="tabs" role="tablist">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('admin.agents.applications', $key === 'open' ? [] : ['status' => $key]) }}" @class(['on' => $status === $key])>
            {{ $label }} <span class="count">{{ $key === 'open' ? $open : ($counts[$key] ?? 0) }}</span>
        </a>
    @endforeach
</div>
<div class="panel flush">
    @if ($applications->isEmpty())
        <p class="empty">No applications here.</p>
    @else
        <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Areas</th><th>Status</th><th>Received</th></tr></thead>
            <tbody>
            @foreach ($applications as $a)
                <tr>
                    <td><a href="{{ route('admin.agents.application', $a) }}"><strong>{{ $a->name }}</strong></a></td>
                    <td>{{ $a->email }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($a->areas, 40) }}</td>
                    <td><span class="badge badge-{{ $a->status }}">{{ $a->label() }}</span></td>
                    <td>{{ $a->created_at->timezone(config('app.timezone'))->format('j M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $applications->links('admin.pagination') }}
@endsection
