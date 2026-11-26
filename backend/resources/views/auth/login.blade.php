@extends('auth.layout')
@section('title', $area === 'agent' ? 'Agent sign in' : 'Admin sign in')
@section('content')
    <h1>{{ $area === 'agent' ? 'Agent sign in' : 'Admin sign in' }}</h1>
    <p class="sub">{{ $area === 'agent' ? 'For approved Masaki Green Realty agents.' : 'For Masaki Green Realty administrators.' }}</p>
    @include('auth._messages')
    <form method="POST" action="{{ route($area.'.login.attempt') }}" novalidate>
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
        <label class="check"><input type="checkbox" name="remember" value="1"> Keep me signed in on this device</label>
        <button class="btn" type="submit">Sign in</button>
    </form>
    <p class="links"><a href="{{ route($area.'.password.request') }}">Forgot your password?</a></p>
@endsection
