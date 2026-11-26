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
@endsection
