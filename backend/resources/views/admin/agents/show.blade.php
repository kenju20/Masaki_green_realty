@extends('admin.layout')
@section('title', 'Agent: '.$agent->name)
@section('content')
@php $p = $agent->agentProfile; @endphp
<p><a href="{{ route('admin.agents.index') }}">← All agents</a></p>
<div class="head-row">
    <h1 class="h1">{{ $agent->name }}</h1>
    <span class="badge badge-{{ $agent->status }}">{{ ucfirst($agent->status) }}</span>
</div>
<div class="grid-2">
    <div class="panel">
        <div class="person">
            @if ($p?->photoUrl())
                <img src="{{ $p->photoUrl() }}" alt="Photo of {{ $agent->name }}" class="avatar">
            @else
                <div class="avatar none" aria-hidden="true">{{ mb_substr($agent->name, 0, 1) }}</div>
            @endif
            <dl class="facts">
                <dt>Email</dt><dd>{{ $agent->email }}</dd>
                <dt>Phone</dt><dd>{{ $p?->phone ?: '—' }}</dd>
                <dt>Specialty</dt><dd>{{ $p?->specialty ?: '—' }}</dd>
                <dt>Areas</dt><dd>{{ $p?->areas ?: '—' }}</dd>
                <dt>Profile address</dt><dd>{{ $p?->slug }}</dd>
            </dl>
        </div>
        <h2 class="h2">Bio</h2>
        <p class="pre">{{ $p?->bio ?: '—' }}</p>
    </div>
    <div class="panel actions">
        <h2 class="h2">Shown on the website</h2>
        <form method="POST" action="{{ route('admin.agents.display', $agent) }}">@csrf
            @foreach (\App\Models\AgentDisplaySetting::FIELDS as $field => $label)
                <label class="check"><input type="checkbox" name="{{ $field }}" value="1" @checked($display->$field)> {{ $label }}</label>
            @endforeach
            <button class="btn btn-line" type="submit">Save website details</button>
        </form>
        <h2 class="h2">Account</h2>
        @if ($agent->isActive())
            <form method="POST" action="{{ route('admin.agents.suspend', $agent) }}">@csrf
                <button class="btn btn-danger" type="submit">Suspend agent</button>
                <p class="muted small">They can't sign in, and their listings are hidden (not deleted) until reactivated.</p>
            </form>
        @else
            <form method="POST" action="{{ route('admin.agents.reactivate', $agent) }}">@csrf
                <button class="btn" type="submit">Reactivate agent</button>
            </form>
        @endif
    </div>
</div>
<div class="section-gap">
    @include('staff._agent-details', ['agent' => $agent, 'action' => route('admin.agents.details', $agent), 'heading' => 'Edit details'])
</div>
@endsection
