@extends('admin.layout')
@section('title', 'Edit '.(\App\Models\Page::LEGAL[$page->key]))
@section('content')
@php
    $t = $page->text();
    $c = $t?->content ?? [];
    $sections = old('sections', array_map(fn ($s, $i) => $s + ['order' => $i + 1], $c['sections'] ?? [], array_keys($c['sections'] ?? [])));
    $next = count($sections) + 1;
    for ($k = 0; $k < 2; $k++) { $sections[] = ['title' => '', 'body' => '', 'order' => $next + $k]; } // empty slots to add sections
@endphp
<p><a href="{{ route('admin.legal.index') }}">← Legal pages</a></p>
<h1 class="h1">{{ $t?->title ?? \App\Models\Page::LEGAL[$page->key] }}</h1>
<form method="POST" action="{{ route('admin.legal.update', $page->key) }}">
    @csrf @method('PUT')
    <div class="panel">
        <label for="title">Page title</label>
        <input class="field" id="title" name="title" required maxlength="200" value="{{ old('title', $t?->title ?? \App\Models\Page::LEGAL[$page->key]) }}">
        <label for="intro">Introduction</label>
        <textarea id="intro" name="intro" rows="3" maxlength="2000">{{ old('intro', $c['intro'] ?? '') }}</textarea>
        <label class="check gap-top"><input type="checkbox" name="show_draft_notice" value="1" @checked(old('show_draft_notice', $page->show_draft_notice))> Show the notice "Draft, pending review by a qualified Tanzanian legal adviser" at the top of the page</label>
        <p class="muted small">Untick only once the lawyer has approved this page. Last updated: {{ $c['updated'] ?? '—' }} (set to today when you save).</p>
    </div>
    <p class="muted small">Sections appear in "order" number order. To remove a section, empty both its heading and text. Two empty sections at the end let you add new ones. Text: blank line between paragraphs, <code>- item</code> lines for bullet lists. Keep "PENDING CONFIRMATION" markers until the facts are confirmed.</p>
    @foreach ($sections as $i => $s)
        <fieldset class="panel legal-section @if (($s['title'] ?? '') === '' && ($s['body'] ?? '') === '') empty @endif">
            <div class="faq-group-fields">
                <input class="field" name="sections[{{ $i }}][title]" maxlength="200" value="{{ $s['title'] ?? '' }}" placeholder="Section heading" aria-label="Section {{ $i + 1 }} heading">
                <input class="field order" type="number" name="sections[{{ $i }}][order]" value="{{ $s['order'] ?? $i + 1 }}" min="0" max="999" aria-label="Section {{ $i + 1 }} order">
            </div>
            @error("sections.$i.title")<span class="field-err">{{ $message }}</span>@enderror
            <textarea name="sections[{{ $i }}][body]" rows="{{ max(3, min(14, substr_count($s['body'] ?? '', "\n") + 3)) }}" maxlength="20000" class="article-editor" aria-label="Section {{ $i + 1 }} text">{{ $s['body'] ?? '' }}</textarea>
        </fieldset>
    @endforeach
    <div class="panel">
        <label for="meta_description">Search description (optional)</label>
        <textarea id="meta_description" name="meta_description" rows="2" maxlength="320">{{ old('meta_description', $t?->meta_description) }}</textarea>
        <button class="btn gap-top" type="submit">Save page</button>
    </div>
</form>
@endsection
