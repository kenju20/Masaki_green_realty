@extends('admin.layout')
@section('title', 'Legal pages')
@section('content')
<h1 class="h1">Legal pages</h1>
<p class="muted small">Privacy Policy, Terms and Conditions and Cookies (Super admin only, DEC-112). Turn off the "pending legal review" notice on a page once the lawyer has approved it (K-018).</p>
<div class="panel flush">
    <table class="table">
        <thead><tr><th>Page</th><th>Last updated</th><th>Review notice</th><th></th></tr></thead>
        <tbody>
        @foreach (\App\Models\Page::LEGAL as $key => $label)
            @php($p = $pages->firstWhere('key', $key))
            <tr>
                <td><strong>{{ $p?->text()?->title ?? $label }}</strong> <span class="muted small">/{{ $key }}</span></td>
                <td class="small">{{ $p?->text()?->content['updated'] ?? '—' }}{{ $p?->editor ? ' · '.$p->editor->name : '' }}</td>
                <td>@if (! $p || $p->show_draft_notice)<span class="badge badge-lead-pending_follow_up">Shown (draft)</span>@else<span class="badge badge-lead-converted">Off (approved)</span>@endif</td>
                <td><a href="{{ route('admin.legal.edit', $key) }}">Edit</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
@endsection
