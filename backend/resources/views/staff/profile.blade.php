@extends($area.'.layout')
@section('title', 'My profile')
@section('content')
<h1 class="h1">My profile</h1>
<p class="muted">{{ $user->name }} · {{ $user->email }} · {{ ['super_admin' => 'Super admin', 'admin' => 'Admin', 'agent' => 'Agent'][$user->role] ?? $user->role }}</p>
<div class="grid-2 wide-left">
    <div>
        @if ($user->isAgent())
            @include('staff._agent-details', ['agent' => $user, 'action' => route('agent.profile.details'), 'heading' => 'Your details on the website'])
        @else
            <div class="panel"><p class="small">Your name and email are changed by the Super admin. To change your email, ask them.</p></div>
        @endif
    </div>
    <form method="POST" action="{{ route($area.'.profile.password') }}" class="panel">
        @csrf @method('PUT')
        <h2 class="h2">Change password</h2>
        <label for="current_password">Current password</label>
        <input class="field" id="current_password" name="current_password" type="password" required autocomplete="current-password">
        <label for="password">New password <span class="muted">(at least 10 characters)</span></label>
        <input class="field" id="password" name="password" type="password" required minlength="10" autocomplete="new-password">
        <label for="password_confirmation">New password again</label>
        <input class="field" id="password_confirmation" name="password_confirmation" type="password" required minlength="10" autocomplete="new-password">
        <p class="muted small">Other devices where you are signed in will be signed out.</p>
        <button class="btn" type="submit">Change password</button>
    </form>
</div>
@endsection
