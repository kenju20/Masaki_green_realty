@extends('admin.layout')
@section('title', $post->exists ? 'Edit article' : 'New article')
@section('content')
@php($tz = config('app.timezone'))
<p><a href="{{ route('admin.insights.index', ['status' => $post->exists ? $post->currentStatus() : 'draft']) }}">← Insights</a></p>
<div class="head-row">
    <h1 class="h1">{{ $post->exists ? $post->title : 'New article' }}</h1>
    @if ($post->exists)<span @class(['badge', 'badge-lead-converted' => $post->currentStatus() === 'published', 'badge-lead-pending_follow_up' => $post->currentStatus() === 'scheduled', 'badge-lead-closed' => in_array($post->currentStatus(), ['draft', 'archived'])])>{{ $post->statusLabel() }}</span>@endif
</div>
@error('publish')<p class="alert alert-error">{{ $message }}</p>@enderror
<div class="grid-2 wide-left">
    <form method="POST" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.insights.update', $post) : route('admin.insights.store') }}" class="panel">
        @csrf
        @if ($post->exists) @method('PUT') @endif
        <label for="title">Title</label>
        <input class="field" id="title" name="title" type="text" required minlength="5" maxlength="200" value="{{ old('title', $post->title) }}">
        @if ($post->exists)<p class="muted small">Web address: /insights/{{ $post->slug }}{{ $post->wasPublished() ? ' (fixed, because it has been on the website)' : ' (follows the title until first published)' }}</p>@endif
        <div class="row-3">
            <div>
                <label for="blog_category_id">Category</label>
                <select id="blog_category_id" name="blog_category_id">
                    <option value="">Choose…</option>
                    @foreach ($categories as $c)<option value="{{ $c->id }}" @selected((int) old('blog_category_id', $post->blog_category_id) === $c->id)>{{ $c->name }}</option>@endforeach
                </select>
            </div>
            <div style="grid-column: span 2">
                <label for="tags">Tags <span class="muted">(separate with commas)</span></label>
                <input class="field" id="tags" name="tags" type="text" maxlength="300" value="{{ old('tags', $post->exists ? $post->tags->pluck('name')->implode(', ') : '') }}" placeholder="e.g. Renting, Tenants, Dar es Salaam">
            </div>
        </div>
        <label for="summary">Summary <span class="muted">(shown on the Insights page, up to 400 characters)</span></label>
        <textarea id="summary" name="summary" rows="2" maxlength="400">{{ old('summary', $post->summary) }}</textarea>
        <label for="body">Article text</label>
        <textarea id="body" name="body" rows="22" maxlength="100000" class="article-editor">{{ old('body', $post->body) }}</textarea>
        <p class="muted small">How to write: <code>## Heading</code> on its own line makes a heading · <code>- item</code> lines make a bullet list · leave a blank line between paragraphs. Web code is shown as plain text.</p>

        <label for="cover">Cover photo <span class="muted">(optional: without one, the branded cover with the category icon is used)</span></label>
        @if ($post->cover_path)
            <img src="{{ $post->coverUrl(800) }}" alt="" class="insight-cover">
            <label class="check"><input type="checkbox" name="remove_cover" value="1"> Remove this cover</label>
        @endif
        <input id="cover" name="cover" type="file" accept="image/jpeg,image/png,image/webp">

        <details @if ($errors->has('meta_title') || $errors->has('meta_description')) open @endif>
            <summary class="small">Search engines (optional)</summary>
            <label for="meta_title">Search title <span class="muted">(up to 160 characters; the title is used if empty)</span></label>
            <input class="field" id="meta_title" name="meta_title" maxlength="160" value="{{ old('meta_title', $post->meta_title) }}">
            <label for="meta_description">Search description <span class="muted">(up to 320 characters; the summary is used if empty)</span></label>
            <textarea id="meta_description" name="meta_description" rows="2" maxlength="320">{{ old('meta_description', $post->meta_description) }}</textarea>
        </details>
        <button class="btn gap-top" type="submit">{{ $post->exists ? 'Save' : 'Save draft' }}</button>
    </form>

    @if ($post->exists)
    <div class="panel actions">
        <h2 class="h2">Publishing</h2>
        <p class="small">
            @switch($post->currentStatus())
                @case('published') On the website since {{ $post->published_at->timezone($tz)->format('j M Y') }}. Saving changes updates it straight away. @break
                @case('scheduled') Goes on the website on {{ $post->published_at->timezone($tz)->format('j M Y \a\t H:i') }}. @break
                @case('archived') Archived: not on the website. @break
                @default Draft: not on the website.
            @endswitch
        </p>
        <a class="btn btn-line" href="{{ route('admin.insights.preview', $post) }}" target="_blank" rel="noopener">Preview</a>
        @if ($post->currentStatus() !== 'published')
            <form method="POST" action="{{ route('admin.insights.publish', $post) }}">@csrf
                <input type="hidden" name="when" value="now">
                <button class="btn" type="submit">Publish now</button>
            </form>
            <form method="POST" action="{{ route('admin.insights.publish', $post) }}">@csrf
                <input type="hidden" name="when" value="schedule">
                <label for="publish_at">Or schedule for (East Africa Time)</label>
                <input class="field" type="datetime-local" id="publish_at" name="publish_at" value="{{ old('publish_at', $post->currentStatus() === 'scheduled' ? $post->published_at->timezone($tz)->format('Y-m-d\TH:i') : '') }}" required>
                @error('publish_at')<span class="field-err">{{ $message }}</span>@enderror
                <button class="btn btn-line" type="submit">Schedule</button>
            </form>
        @endif
        @if (in_array($post->currentStatus(), ['published', 'scheduled', 'archived']))
            <form method="POST" action="{{ route('admin.insights.draft', $post) }}">@csrf<button class="btn btn-line" type="submit">Back to draft</button></form>
        @endif
        @if ($post->currentStatus() !== 'archived')
            <form method="POST" action="{{ route('admin.insights.archive', $post) }}">@csrf<button class="btn btn-line" type="submit">Archive</button></form>
        @endif
        <p class="muted small">Read time: about {{ $post->readMinutes() }} min. Last saved {{ $post->updated_at->timezone($tz)->format('j M Y, H:i') }}.</p>
        @can('delete-permanently')
            <form method="POST" action="{{ route('admin.insights.destroy', $post) }}" class="danger-zone">@csrf @method('DELETE')
                <label class="check"><input type="checkbox" name="confirm" value="1" required> Delete this article permanently. This can't be undone.</label>
                @error('confirm')<span class="field-err">{{ $message }}</span>@enderror
                <button class="btn btn-danger" type="submit">Delete permanently</button>
            </form>
        @endcan
        @include('admin._seo-check', ['seo' => \App\Support\Seo\SeoCheck::article($post)])
    </div>
    @endif
</div>
@endsection
