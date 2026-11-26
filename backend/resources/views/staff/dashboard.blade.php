<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $area === 'agent' ? 'Agent' : 'Admin' }} dashboard | Masaki Green Realty</title>
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}">
</head>
<body>
    <header class="topbar">
        <strong>Masaki Green Realty · {{ $area === 'agent' ? 'Agent' : 'Admin' }}</strong>
        <form method="POST" action="{{ route($area.'.logout') }}">@csrf<button type="submit">Sign out</button></form>
    </header>
    <main class="page">
        <div class="panel">
            <h1>Welcome, {{ auth()->user()->name }}</h1>
            <p>You are signed in as <strong>{{ str_replace('_', ' ', auth()->user()->role) }}</strong>.</p>
            <p>The {{ $area === 'agent' ? 'agent' : 'admin' }} dashboard is built in a later section (B15).</p>
            @if ($area === 'admin')
                <p><a href="{{ route('admin.listings.index') }}">Listings</a>
                @can('manage-agents') · <a href="{{ route('admin.agents.applications') }}">Agent applications</a> · <a href="{{ route('admin.agents.index') }}">Agents</a>@endcan
                @can('manage-content') · <a href="{{ route('admin.lists.index', 'categories') }}">Lists</a>@endcan</p>
            @else
                <p><a href="{{ route('agent.listings.index') }}">My listings</a> · <a href="{{ route('agent.listings.create') }}">Add a listing</a></p>
            @endif
        </div>
    </main>
</body>
</html>
