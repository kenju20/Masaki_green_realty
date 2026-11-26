@extends('admin.layout')
@section('title', 'Insights')
@section('content')
<div class="head-row spread">
    <h1 class="h1">Insights</h1>
    <a class="btn btn-inline btn-sm" href="{{ route('admin.insights.create') }}">New article</a>
</div>
<p class="muted small">Articles for the Insights pages. Drafts, scheduled and archived articles are never shown on the website. Categories are managed in <a href="{{ route('admin.lists.index', 'insight-categories') }}">Lists</a>.</p>
<div class="tabs">
    @foreach (\App\Models\BlogPost::STATUSES as $key => $label)
        <a href="{{ route('admin.insights.index', ['status' => $key]) }}" @class(['on' => $tab === $key])>{{ $label }} <span class="count">{{ $counts[$key] }}</span></a>
    @endforeach
</div>
<form method="GET" class="filter-row">
    <input type="hidden" name="status" value="{{ $tab }}">
    <input type="search" name="q" value="{{ $search }}" placeholder="Search by title" aria-label="Search articles">
    <button class="btn btn-line btn-inline" type="submit">Search</button>
</form>
<div class="panel flush">
    @if ($posts->isEmpty())
        <p class="empty">No articles here.</p>
    @else
        <table class="table">
            <thead><tr><th>Title</th><th>Category</th><th>{{ $tab === 'draft' ? 'Last saved' : ($tab === 'scheduled' ? 'Goes live' : 'Published') }}</th><th></th></tr></thead>
            <tbody>
            @foreach ($posts as $p)
                <tr>
                    <td><a href="{{ route('admin.insights.edit', $p) }}"><strong>{{ $p->title }}</strong></a>
                        @if ($p->summary)<div class="muted small clip">{{ $p->summary }}</div>@endif</td>
                    <td class="small">{{ $p->category?->name ?? '—' }}</td>
                    <td class="small">{{ ($tab === 'draft' ? $p->updated_at : $p->published_at)?->timezone(config('app.timezone'))->format('j M Y, H:i') ?? '—' }}</td>
                    <td><a class="small" href="{{ route('admin.insights.preview', $p) }}">Preview</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
{{ $posts->links('admin.pagination') }}
@endsection
