@extends('admin.layout')
@section('title', 'Team')
@section('content')
<div class="head-row spread">
    <h1 class="h1">Team</h1>
    <a class="btn btn-inline btn-sm" href="{{ route('admin.team.create') }}">Add a person</a>
</div>
<p class="muted small">People shown in the About page's team section (DEC-044). Job titles only as stated in the company profile (DEC-046).</p>
<div class="panel flush">
    @if ($members->isEmpty())
        <p class="empty">No team members yet.</p>
    @else
        <table class="table">
            <thead><tr><th></th><th>Name</th><th>Title</th><th>Order</th><th>Shown</th></tr></thead>
            <tbody>
            @foreach ($members as $m)
                <tr @class(['muted' => ! $m->is_published])>
                    <td>@if ($m->photo_path)<img src="{{ $m->photoUrl(400) }}" alt="" class="team-thumb">@endif</td>
                    <td><a href="{{ route('admin.team.edit', $m) }}"><strong>{{ $m->name }}</strong></a></td>
                    <td class="small">{{ $m->title ?? '—' }}</td>
                    <td class="small">{{ $m->sort_order }}</td>
                    <td class="small">{{ $m->is_published ? 'Yes' : 'Hidden' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
