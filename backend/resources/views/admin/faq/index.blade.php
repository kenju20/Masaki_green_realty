@extends('admin.layout')
@section('title', 'FAQ')
@section('content')
<div class="head-row spread">
    <h1 class="h1">FAQ</h1>
    <a class="btn btn-inline btn-sm" href="{{ route('admin.faq.create') }}">New question</a>
</div>
<p class="muted small">Questions and answers for the FAQ page, in groups. Hidden questions and groups are kept but not shown on the website. Lower "order" numbers come first.</p>
@foreach ($groups as $g)
    <div class="panel flush faq-group">
        <form method="POST" action="{{ route('admin.faq.groups.update', $g) }}" class="faq-group-head">@csrf @method('PUT')
            <div class="faq-group-fields">
                <input class="field" name="name" value="{{ $g->name }}" maxlength="120" required aria-label="Group name">
                <input class="field order" type="number" name="sort_order" value="{{ $g->sort_order }}" min="0" max="9999" aria-label="Order">
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked($g->is_active)> Shown</label>
                <button class="btn btn-line btn-inline btn-sm" type="submit">Save group</button>
            </div>
            <textarea name="note" rows="2" maxlength="1000" placeholder="Optional note shown above this group's questions (e.g. not legal advice)" aria-label="Group note">{{ $g->note }}</textarea>
        </form>
        <table class="table">
            <thead><tr><th>Question</th><th>Order</th><th>Shown</th></tr></thead>
            <tbody>
            @forelse ($g->faqs as $f)
                <tr @class(['muted' => ! $f->is_published])>
                    <td><a href="{{ route('admin.faq.edit', $f) }}">{{ $f->question }}</a></td>
                    <td class="small">{{ $f->sort_order }}</td>
                    <td class="small">{{ $f->is_published ? 'Yes' : 'Hidden' }}</td>
                </tr>
            @empty
                <tr><td colspan="3" class="muted small">No questions yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        <p class="pad small"><a href="{{ route('admin.faq.create', ['group' => $g->id]) }}">+ Add a question to this group</a></p>
    </div>
@endforeach
<div class="panel">
    <h2 class="h2">Add a group</h2>
    <form method="POST" action="{{ route('admin.faq.groups.store') }}">@csrf
        <div class="row-3">
            <div style="grid-column: span 2"><label for="g-name">Name</label><input class="field" id="g-name" name="name" maxlength="120" required value="{{ old('name') }}"></div>
            <div><label for="g-order">Order</label><input class="field" id="g-order" type="number" name="sort_order" min="0" max="9999" value="{{ old('sort_order', ($groups->max('sort_order') ?? 0) + 1) }}"></div>
        </div>
        <label for="g-note">Note (optional)</label>
        <textarea id="g-note" name="note" rows="2" maxlength="1000">{{ old('note') }}</textarea>
        <button class="btn btn-line btn-inline gap-top" type="submit">Add group</button>
    </form>
</div>
@endsection
