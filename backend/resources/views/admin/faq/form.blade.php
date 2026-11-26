@extends('admin.layout')
@section('title', $faq->exists ? 'Edit question' : 'New question')
@section('content')
<p><a href="{{ route('admin.faq.index') }}">← FAQ</a></p>
<h1 class="h1">{{ $faq->exists ? 'Edit question' : 'New question' }}</h1>
<form method="POST" action="{{ $faq->exists ? route('admin.faq.update', $faq) : route('admin.faq.store') }}" class="panel">
    @csrf @if ($faq->exists) @method('PUT') @endif
    <div class="row-3">
        <div style="grid-column: span 2">
            <label for="faq_group_id">Group</label>
            <select id="faq_group_id" name="faq_group_id" required>
                @foreach ($groups as $g)<option value="{{ $g->id }}" @selected((int) old('faq_group_id', $faq->faq_group_id) === $g->id)>{{ $g->name }}{{ $g->is_active ? '' : ' (hidden)' }}</option>@endforeach
            </select>
        </div>
        <div><label for="sort_order">Order</label><input class="field" type="number" id="sort_order" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $faq->sort_order ?? 0) }}"></div>
    </div>
    <label for="question">Question</label>
    <input class="field" id="question" name="question" required minlength="5" maxlength="300" value="{{ old('question', $faq->question) }}">
    <label for="answer">Answer</label>
    <textarea id="answer" name="answer" rows="8" required maxlength="10000" class="article-editor">{{ old('answer', $faq->answer) }}</textarea>
    <p class="muted small">Leave a blank line between paragraphs; <code>- item</code> lines make a bullet list. No fees, rates or timelines that haven't been confirmed (DEC-048).</p>
    <label class="check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $faq->is_published))> Shown on the website</label>
    <button class="btn gap-top" type="submit">Save</button>
</form>
@endsection
