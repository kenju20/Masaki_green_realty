@extends('admin.layout')
@section('title', 'Agents')
@section('content')
<h1 class="h1">Agents</h1>
<div class="panel flush">
    @if ($agents->isEmpty())
        <p class="empty">No agents yet. Approved applications appear here.</p>
    @else
        <table class="table">
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Last sign-in</th></tr></thead>
            <tbody>
            @foreach ($agents as $agent)
                <tr>
                    <td><a href="{{ route('admin.agents.show', $agent) }}"><strong>{{ $agent->name }}</strong></a></td>
                    <td>{{ $agent->email }}</td>
                    <td>{{ $agent->phone }}</td>
                    <td><span class="badge badge-{{ $agent->status }}">{{ ucfirst($agent->status) }}</span></td>
                    <td>{{ $agent->last_login_at?->timezone(config('app.timezone'))->format('j M Y') ?? 'Never' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $agents->links('admin.pagination') }}
@endsection
