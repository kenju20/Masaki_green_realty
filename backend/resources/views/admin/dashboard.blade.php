@extends('admin.layout')
@section('title', 'Dashboard')
@section('content')
<h1 class="h1">Welcome, {{ auth()->user()->name }}</h1>
<p class="muted">Role: {{ auth()->user()->isSuperAdmin() ? 'Super admin' : 'Admin' }}.</p>

<h2 class="h2 section-gap">Waiting for you</h2>
<div class="tiles">
    @foreach ($todo as $t)
        <a class="tile {{ $t['count'] > 0 && empty($t['info']) ? 'attention' : '' }}" href="{{ $t['url'] }}">
            <strong>{{ number_format($t['count']) }}</strong><span>{{ $t['label'] }}</span>
        </a>
    @endforeach
</div>

<div class="grid-2 section-gap">
    <section class="panel" aria-labelledby="recent-title">
        <h2 class="h2" id="recent-title">Recent work on listings and content</h2>
        @if ($recent->isEmpty())
            <p class="muted">Nothing yet.</p>
        @else
            <ul class="feed">
                @foreach ($recent as $r)
                    <li>
                        <time datetime="{{ $r->when->toIso8601String() }}">{{ $r->when->format('j M Y, H:i') }}</time>
                        <strong>{{ $r->who }}</strong> · {{ $r->label }}
                        @if ($r->subject) · @if ($r->subject['url'])<a href="{{ $r->subject['url'] }}">{{ $r->subject['text'] }}</a>@else{{ $r->subject['text'] }}@endif @endif
                    </li>
                @endforeach
            </ul>
        @endif
        @can('manage-admin-users')<p class="small"><a href="{{ route('admin.activity.index') }}">Full activity log →</a></p>@endcan
    </section>

    @if ($health)
        <section class="panel" aria-labelledby="health-title">
            <h2 class="h2" id="health-title">Site health</h2>
            <ul class="health">
                @foreach ($health as $h)
                    <li @class(['bad' => ! $h['ok']])>
                        <span class="dot" aria-hidden="true"></span>
                        <span><strong>{{ $h['label'] }}</strong><span class="visually-hidden">{{ $h['ok'] ? ': fine' : ': needs attention' }}</span><br>
                        <span class="small">{{ $h['text'] }}</span> · <a class="small" href="{{ $h['url'] }}">Open</a></span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>

@if ($usage)
    @php $hum = fn ($b) => \App\Support\DiskUsage::human($b); @endphp
    <section class="panel section-gap">
        <h2 class="h2">Disk space used by uploads</h2>
        <div class="usage">
            <div><strong>{{ $hum($usage['total']) }}</strong>Total ({{ number_format($usage['files']) }} files)</div>
            <div><strong>{{ $hum($usage['photos']) }}</strong>Listing photos</div>
            <div><strong>{{ $hum($usage['videos']) }}</strong>Listing videos</div>
            <div><strong>{{ $hum($usage['agents']) }}</strong>Agent photos</div>
        </div>
        <p class="muted small">Compare with the disk limit on the cPanel home page. Database and backups are not included.</p>
    </section>
@endif
@endsection
