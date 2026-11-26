@extends('auth.layout')
@section('title', 'Choose a new password')
@section('content')
    <h1>Choose a new password</h1>
    <p class="sub">At least 10 characters.</p>
    @include('auth._messages')
    <form method="POST" action="{{ route('password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="username" required>
        <label for="password">New password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" required>
        <label for="password_confirmation">Repeat new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
        <button class="btn" type="submit">Save new password</button>
    </form>
@endsection
