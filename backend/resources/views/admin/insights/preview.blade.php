@extends('admin.layout')
@section('title', 'Preview: '.$post->title)
@section('content')
<p class="alert alert-info small">Preview{{ $post->isPublic() ? '' : ': this article is not on the website' }}. <a href="{{ route('admin.insights.edit', $post) }}">Back to editing</a></p>
<article class="insight-preview">
    @if ($post->cover_path)
        <img src="{{ $post->coverUrl(1600) }}" alt="" class="insight-hero">
    @else
        <div class="insight-hero branded"><span>{{ $post->category?->name ?? 'Insights' }}</span></div>
    @endif
    <p class="eyebrow">{{ $post->category?->name ?? 'No category yet' }} · {{ $post->readMinutes() }} min read{{ $post->published_at ? ' · '.$post->published_at->timezone(config('app.timezone'))->format('j F Y') : '' }}</p>
    <h1>{{ $post->title }}</h1>
    @if ($post->summary)<p class="lead">{{ $post->summary }}</p>@endif
    @foreach ($post->blocks() as $b)
        @if (isset($b['h']))<h2>{{ $b['h'] }}</h2>
        @elseif (isset($b['list']))<ul>@foreach ($b['list'] as $i)<li>{{ $i }}</li>@endforeach</ul>
        @else<p>{{ $b['p'] }}</p>@endif
    @endforeach
    @if ($post->tags->isNotEmpty())<p class="tags">@foreach ($post->tags as $t)<span>{{ $t->name }}</span>@endforeach</p>@endif
</article>
@endsection
