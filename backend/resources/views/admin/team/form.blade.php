@extends('admin.layout')
@section('title', $member->exists ? 'Edit '.$member->name : 'Add a person')
@section('content')
<p><a href="{{ route('admin.team.index') }}">← Team</a></p>
<h1 class="h1">{{ $member->exists ? $member->name : 'Add a person' }}</h1>
<div class="grid-2 wide-left">
    <form method="POST" enctype="multipart/form-data" action="{{ $member->exists ? route('admin.team.update', $member) : route('admin.team.store') }}" class="panel">
        @csrf @if ($member->exists) @method('PUT') @endif
        <div class="row-3">
            <div style="grid-column: span 2"><label for="name">Name</label><input class="field" id="name" name="name" required maxlength="120" value="{{ old('name', $member->name) }}"></div>
            <div><label for="sort_order">Order</label><input class="field" type="number" id="sort_order" name="sort_order" min="0" max="9999" value="{{ old('sort_order', $member->sort_order ?? 0) }}"></div>
        </div>
        <label for="title">Job title <span class="muted">(optional, only as stated in the company profile)</span></label>
        <input class="field" id="title" name="title" maxlength="120" value="{{ old('title', $member->title) }}">
        <label for="bio">Bio <span class="muted">(blank line between paragraphs)</span></label>
        <textarea id="bio" name="bio" rows="10" maxlength="5000">{{ old('bio', $member->bio) }}</textarea>
        <label for="photo">Photo</label>
        @if ($member->photo_path)
            <img src="{{ $member->photoUrl(400) }}" alt="" class="insight-cover" style="max-width: 180px">
            <label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove this photo</label>
        @endif
        <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
        <label class="check gap-top"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $member->is_published))> Shown on the About page</label>
        <button class="btn gap-top" type="submit">Save</button>
    </form>
    @if ($member->exists)
        @can('delete-permanently')
        <div class="panel actions">
            <h2 class="h2">Remove</h2>
            <p class="small">To take someone off the page, untick "Shown". If they have left and their details and photo should go, the Super admin can delete them.</p>
            <form method="POST" action="{{ route('admin.team.destroy', $member) }}">@csrf @method('DELETE')
                <label class="check"><input type="checkbox" name="confirm" value="1" required> Delete {{ $member->name }} and the photo permanently.</label>
                @error('confirm')<span class="field-err">{{ $message }}</span>@enderror
                <button class="btn btn-danger" type="submit">Delete permanently</button>
            </form>
        </div>
        @endcan
    @endif
</div>
@endsection
