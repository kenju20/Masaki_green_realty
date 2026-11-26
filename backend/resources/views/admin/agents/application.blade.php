@extends('admin.layout')
@section('title', 'Application: '.$application->name)
@section('content')
<p><a href="{{ route('admin.agents.applications') }}">← All applications</a></p>
<div class="head-row">
    <h1 class="h1">{{ $application->name }}</h1>
    <span class="badge badge-{{ $application->status }}">{{ $application->label() }}</span>
</div>
<div class="grid-2">
    <div class="panel">
        <div class="person">
            @if ($application->photoUrl())
                <img src="{{ $application->photoUrl() }}" alt="Photo of {{ $application->name }}" class="avatar">
            @else
                <div class="avatar none" aria-hidden="true">{{ mb_substr($application->name, 0, 1) }}</div>
            @endif
            <dl class="facts">
                <dt>Email</dt><dd><a href="mailto:{{ $application->email }}">{{ $application->email }}</a></dd>
                <dt>Phone</dt><dd>{{ $application->phone }}</dd>
                <dt>Specialty</dt><dd>{{ $application->specialty ?: '—' }}</dd>
                <dt>Areas</dt><dd>{{ $application->areas ?: '—' }}</dd>
            </dl>
        </div>
        <h2 class="h2">Bio</h2>
        <p class="pre">{{ $application->bio ?: '—' }}</p>
        <p class="muted small">Received {{ $application->created_at->timezone(config('app.timezone'))->format('j M Y, H:i') }}. Agreed to the terms {{ $application->agreed_terms_at->timezone(config('app.timezone'))->format('j M Y, H:i') }}.</p>
        @if ($application->reviewed_at)
            <p class="muted small">Last action by {{ $application->reviewer?->name ?? 'a former admin' }} on {{ $application->reviewed_at->timezone(config('app.timezone'))->format('j M Y, H:i') }}.</p>
        @endif
        @if ($application->admin_note)
            <h2 class="h2">{{ $application->status === 'rejected' ? 'Reason given' : 'Note sent to applicant' }}</h2>
            <p class="pre">{{ $application->admin_note }}</p>
        @endif
        @if ($application->user)
            <p><a href="{{ route('admin.agents.show', $application->user) }}">Open agent account →</a></p>
        @endif
    </div>
    <div class="panel actions">
        <h2 class="h2">Actions</h2>
        @if (! collect(['review', 'approve', 'reject', 'request_info'])->contains(fn ($a) => $application->can($a)))
            <p class="muted">No actions: this application is {{ strtolower($application->label()) }}.</p>
        @endif
        @if ($application->can('review'))
            <form method="POST" action="{{ route('admin.agents.review', $application) }}">@csrf
                <button class="btn btn-line" type="submit">Mark as under review</button>
            </form>
        @endif
        @if ($application->can('approve'))
            <form method="POST" action="{{ route('admin.agents.approve', $application) }}">@csrf
                <button class="btn" type="submit">Approve and create agent account</button>
                <p class="muted small">The applicant gets an email to set their password.</p>
            </form>
        @endif
        @if ($application->can('request_info'))
            <form method="POST" action="{{ route('admin.agents.request-info', $application) }}">@csrf
                <label for="note">Ask for more information</label>
                <textarea id="note" name="note" rows="3" required maxlength="2000" placeholder="What should the applicant add or change?">{{ old('note') }}</textarea>
                <button class="btn btn-line" type="submit">Send request</button>
            </form>
        @endif
        @if ($application->can('reject'))
            <form method="POST" action="{{ route('admin.agents.reject', $application) }}">@csrf
                <label for="reason">Reject with a reason</label>
                <textarea id="reason" name="reason" rows="3" required maxlength="2000" placeholder="The reason is emailed to the applicant.">{{ old('reason') }}</textarea>
                <button class="btn btn-danger" type="submit">Reject application</button>
            </form>
        @endif
    </div>
</div>
@endsection
