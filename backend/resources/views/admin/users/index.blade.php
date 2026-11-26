@extends('admin.layout')
@section('title', 'Users')
@section('content')
<h1 class="h1">Staff accounts</h1>
<p class="muted">Super admins and Admins. Agents are managed on the <a href="{{ route('admin.agents.index') }}">Agents</a> page. New staff set their own password from an emailed link: nobody else sees it.</p>
@error('user')<p class="alert alert-err">{{ $message }}</p>@enderror
<div class="grid-2 wide-left">
    <div class="panel flush">
        <table class="table stack">
            <thead><tr><th>Name</th><th>Role</th><th>Status</th><th>Last sign-in</th><th><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
            @foreach ($users as $u)
                @php $me = $u->is(auth()->user()); @endphp
                <tr>
                    <td><strong>{{ $u->name }}</strong>@if ($me) <span class="muted">(you)</span>@endif<br><span class="small muted">{{ $u->email }}</span></td>
                    <td>
                        @if ($me)
                            {{ $roles[$u->role] }}
                        @else
                            <form method="POST" action="{{ route('admin.users.role', $u) }}" class="inline-form">@csrf
                                <label class="visually-hidden" for="role-{{ $u->id }}">Role for {{ $u->name }}</label>
                                <select id="role-{{ $u->id }}" name="role">@foreach ($roles as $k => $label)<option value="{{ $k }}" @selected($u->role === $k)>{{ $label }}</option>@endforeach</select>
                                <button class="btn btn-line btn-inline btn-sm" type="submit">Change</button>
                            </form>
                        @endif
                    </td>
                    <td>
                        <span class="badge badge-{{ $u->status }}">{{ ucfirst($u->status) }}</span>
                        @if ($u->password === null)<br><span class="small muted">Password not set yet</span>@endif
                    </td>
                    <td class="small">{{ $u->last_login_at ? $u->last_login_at->timezone(config('app.timezone'))->format('j M Y, H:i') : 'Never' }}</td>
                    <td>
                        @unless ($me)
                            @if ($u->isActive())
                                <form method="POST" action="{{ route('admin.users.suspend', $u) }}" class="inline-form" onsubmit="return confirm('Suspend {{ addslashes($u->name) }}? They are signed out on their next click.')">@csrf
                                    <button class="btn btn-line btn-inline btn-sm" type="submit">Suspend</button></form>
                            @else
                                <form method="POST" action="{{ route('admin.users.reactivate', $u) }}" class="inline-form">@csrf
                                    <button class="btn btn-line btn-inline btn-sm" type="submit">Reactivate</button></form>
                            @endif
                        @endunless
                        @if ($u->password === null && $u->isActive())
                            <form method="POST" action="{{ route('admin.users.resend', $u) }}" class="inline-form">@csrf
                                <button class="btn btn-line btn-inline btn-sm" type="submit">Send invitation again</button></form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <form method="POST" action="{{ route('admin.users.store') }}" class="panel">
        @csrf
        <h2 class="h2">Add a staff member</h2>
        <label for="name">Name</label>
        <input class="field" id="name" name="name" required maxlength="120" value="{{ old('name') }}">
        <label for="email">Email</label>
        <input class="field" id="email" name="email" type="email" required maxlength="190" value="{{ old('email') }}">
        <label for="role">Role</label>
        <select id="role" name="role">@foreach ($roles as $k => $label)<option value="{{ $k }}" @selected(old('role', 'admin') === $k)>{{ $label }}</option>@endforeach</select>
        <p class="muted small">Admins handle listings, agents, enquiries and content. Super admins can also change settings, manage staff accounts and delete permanently.</p>
        <button class="btn" type="submit">Add and send invitation</button>
    </form>
</div>
@endsection
