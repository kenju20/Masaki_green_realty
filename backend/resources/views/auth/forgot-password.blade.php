@extends('auth.layout')
@section('title', 'Reset your password')
@section('content')
    <h1>Reset your password</h1>
    <p class="sub">Enter your email and we will send you a link to choose a new password.</p>
    @include('auth._messages')
    <form method="POST" action="{{ route($area.'.password.email') }}" novalidate>
        @csrf
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
        <button class="btn" type="submit">Send reset link</button>
    </form>
    <p class="links"><a href="{{ route($area.'.login') }}">Back to sign in</a></p>
@endsection
