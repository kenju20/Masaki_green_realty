<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') | Masaki Green Realty</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('css/staff.css') }}?v={{ filemtime(public_path('css/staff.css')) }}">
</head>
<body>
    <main class="auth-wrap">
        <div class="auth-card">
            <img class="auth-logo" src="{{ asset('images/brand/masaki-logo-full-color-360w.webp') }}" alt="Masaki Green Realty" width="139" height="88">
            @yield('content')
        </div>
    </main>
</body>
</html>
