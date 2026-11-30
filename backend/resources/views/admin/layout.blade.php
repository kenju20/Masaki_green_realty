<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | Admin | Masaki Green Realty</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}?v={{ filemtime(public_path('css/staff.css')) }}">
</head>
<body>
    <header class="topbar">
        <strong>Masaki Green Realty · Admin</strong>
        <div class="topbar-right">
            <a href="{{ route('admin.profile') }}" @class(['on' => request()->routeIs('admin.profile')])>{{ auth()->user()->name }} · My profile</a>
            <form method="POST" action="{{ route('admin.logout') }}">@csrf<button type="submit">Sign out</button></form>
        </div>
    </header>
    <nav class="subnav" aria-label="Admin">
        <a href="{{ route('admin.dashboard') }}" @class(['on' => request()->routeIs('admin.dashboard')])>Dashboard</a>
        <a href="{{ route('admin.listings.index') }}" @class(['on' => request()->routeIs('admin.listings.*')])>Listings</a>
        <a href="{{ route('admin.enquiries.index') }}" @class(['on' => request()->routeIs('admin.enquiries.*')])>Enquiries</a>
        @can('manage-agents')
            <a href="{{ route('admin.agents.applications') }}" @class(['on' => request()->routeIs('admin.agents.application*', 'admin.agents.review')])>Agent applications</a>
            <a href="{{ route('admin.agents.index') }}" @class(['on' => request()->routeIs('admin.agents.index', 'admin.agents.show')])>Agents</a>
        @endcan
        @can('manage-content')
            <a href="{{ route('admin.insights.index') }}" @class(['on' => request()->routeIs('admin.insights.*')])>Insights</a>
            <a href="{{ route('admin.faq.index') }}" @class(['on' => request()->routeIs('admin.faq.*')])>FAQ</a>
            <a href="{{ route('admin.team.index') }}" @class(['on' => request()->routeIs('admin.team.*')])>Team</a>
            <a href="{{ route('admin.lists.index', 'categories') }}" @class(['on' => request()->routeIs('admin.lists.*')])>Lists</a>
        @endcan
        @can('manage-settings')
            <a href="{{ route('admin.exchange-rate.index') }}" @class(['on' => request()->routeIs('admin.exchange-rate.*')])>Exchange rate</a>
            <a href="{{ route('admin.email.index') }}" @class(['on' => request()->routeIs('admin.email.*')])>Email</a>
            <a href="{{ route('admin.newsletter.index') }}" @class(['on' => request()->routeIs('admin.newsletter.*')])>Newsletter</a>
            <a href="{{ route('admin.legal.index') }}" @class(['on' => request()->routeIs('admin.legal.*')])>Legal pages</a>
            <a href="{{ route('admin.settings.edit') }}" @class(['on' => request()->routeIs('admin.settings.*')])>Settings</a>
        @endcan
        @can('manage-admin-users')
            <a href="{{ route('admin.users.index') }}" @class(['on' => request()->routeIs('admin.users.*')])>Users</a>
            <a href="{{ route('admin.activity.index') }}" @class(['on' => request()->routeIs('admin.activity.*')])>Activity log</a>
            <a href="{{ route('admin.personal-data.index') }}" @class(['on' => request()->routeIs('admin.personal-data.*')])>Personal data</a>
        @endcan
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
