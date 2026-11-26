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
                @can('manage-content') · <a href="{{ route('admin.lists.index', 'categories') }}">Lists</a>@endcan
                @can('manage-settings') · <a href="{{ route('admin.exchange-rate.index') }}">Exchange rate</a>@endcan</p>
            @else
                <p><a href="{{ route('agent.listings.index') }}">My listings</a> · <a href="{{ route('agent.listings.create') }}">Add a listing</a></p>
            @endif
        </div>
        @if ($usage)
            @php $h = fn ($b) => \App\Support\DiskUsage::human($b); @endphp
            <div class="panel" style="margin-top:18px">
                <h2 class="h2" style="margin-top:0">Disk space used by uploads</h2>
                <div class="usage">
                    <div><strong>{{ $h($usage['total']) }}</strong>Total ({{ number_format($usage['files']) }} files)</div>
                    <div><strong>{{ $h($usage['photos']) }}</strong>Listing photos</div>
                    <div><strong>{{ $h($usage['videos']) }}</strong>Listing videos</div>
                    <div><strong>{{ $h($usage['agents']) }}</strong>Agent photos</div>
                </div>
                <p class="muted small">Compare with the disk limit on the cPanel home page. Database and backups are not included.</p>
            </div>
        @endif
    </main>
</body>
</html>
