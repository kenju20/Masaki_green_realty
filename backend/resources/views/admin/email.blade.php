@extends('admin.layout')
@section('title', 'Email')
@section('content')
<h1 class="h1">Email</h1>
<div class="grid-2">
    <div class="panel">
        <h2 class="h2">Settings in use</h2>
        <dl class="facts">
            @foreach ($settings as $label => $value)
                <dt>{{ $label }}</dt><dd>{{ $value }}</dd>
            @endforeach
        </dl>
        <p class="muted small">These come from the server's <code>.env</code> file (DEPLOYMENT.md §2.6). The password is never shown here.</p>
    </div>
    <div class="panel actions">
        <h2 class="h2">Send a test email</h2>
        <form method="POST" action="{{ route('admin.email.test') }}">@csrf
            <label for="to">Send to</label>
            <input class="field" type="email" id="to" name="to" value="{{ $to }}" required maxlength="255">
            <button class="btn" type="submit">Send test email</button>
            <p class="muted small">Up to 5 tests every 10 minutes.</p>
        </form>
    </div>
</div>
<div class="panel">
    <h2 class="h2">Scheduled jobs (cron)</h2>
    @if ($cronRunning)
        <p><span class="badge badge-lead-converted">Running</span> Last run {{ $lastRun->timezone(config('app.timezone'))->format('j M Y, H:i') }}. Emails are sent in the background every 5 minutes.</p>
    @else
        <p><span class="badge badge-lead-pending_follow_up">Not running</span>
            {{ $lastRun ? 'Last run '.$lastRun->timezone(config('app.timezone'))->format('j M Y, H:i').'.' : 'The schedule has never run.' }}
            Emails are sent straight after each page instead, and the daily clean-up runs when staff open their dashboard. To turn cron on, see DEPLOYMENT.md §2.8.</p>
    @endif
    <p class="muted small">Emails waiting to be sent: {{ $waiting }}.</p>
</div>
<div class="panel flush">
    <div class="head-row spread pad">
        <h2 class="h2">Failed emails</h2>
        @if ($failed->count() > 1)
            <form method="POST" action="{{ route('admin.email.retry-all') }}">@csrf<button class="btn btn-line btn-inline btn-sm" type="submit">Try all again</button></form>
        @endif
    </div>
    @if ($failed->isEmpty())
        <p class="empty">No failed emails.</p>
    @else
        <table class="table">
            <thead><tr><th>Email</th><th>To</th><th>Failed</th><th>Reason</th><th></th></tr></thead>
            <tbody>
            @foreach ($failed as $f)
                <tr>
                    <td>{{ $f->email }}</td>
                    <td class="small">{{ $f->to }}</td>
                    <td class="small">{{ $f->failed_at->timezone(config('app.timezone'))->format('j M Y, H:i') }}</td>
                    <td class="small muted">{{ $f->reason }}</td>
                    <td><form method="POST" action="{{ route('admin.email.retry', $f->uuid) }}">@csrf<button class="btn btn-line btn-inline btn-sm" type="submit">Try again</button></form></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
    <p class="muted small pad">An email is tried 3 times (about 1, 5 and 15 minutes apart) before it appears here. Failed emails are removed after 30 days.</p>
</div>
@endsection
