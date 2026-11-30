<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | Agent | Masaki Green Realty</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}?v={{ filemtime(public_path('css/staff.css')) }}">
</head>
<body>
    <header class="topbar">
        <strong>Masaki Green Realty · Agent</strong>
        <div class="topbar-right">
            <a href="{{ route('agent.profile') }}" @class(['on' => request()->routeIs('agent.profile')])>{{ auth()->user()->name }} · My profile</a>
            <form method="POST" action="{{ route('agent.logout') }}">@csrf<button type="submit">Sign out</button></form>
        </div>
    </header>
    <nav class="subnav" aria-label="Agent">
        <a href="{{ route('agent.dashboard') }}" @class(['on' => request()->routeIs('agent.dashboard')])>Dashboard</a>
        <a href="{{ route('agent.listings.index') }}" @class(['on' => request()->routeIs('agent.listings.*')])>My listings</a>
        <a href="{{ route('agent.enquiries.index') }}" @class(['on' => request()->routeIs('agent.enquiries.*')])>My leads</a>
    </nav>
    <main class="page wide">
        @if (session('status'))<div class="alert alert-ok" role="status">{{ session('status') }}</div>@endif
        @if (session('warning'))<div class="alert alert-warn" role="status">{{ session('warning') }}</div>@endif
        @if ($errors->any())
            <div class="alert alert-err" role="alert">@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        @endif
        @yield('content')
    </main>
<script src="{{ asset('js/staff.js') }}?v={{ filemtime(public_path('js/staff.js')) }}" defer></script>
</body>
</html>
