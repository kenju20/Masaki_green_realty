{{-- An agent's public details (B15, DEC-117): used on My profile (agent) and the admin agent page --}}
@php $p = $agent->agentProfile; @endphp
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="panel">
    @csrf @method('PUT')
    <h2 class="h2">{{ $heading }}</h2>
    <p class="muted small">Changes show on the website straight away. Which details are shown is set by an admin.</p>
    <div class="row-3">
        <div style="grid-column: span 2"><label for="display_name">Name shown on the website</label>
            <input class="field" id="display_name" name="display_name" required maxlength="120" value="{{ old('display_name', $p?->display_name ?? $agent->name) }}"></div>
        <div><label for="phone">Phone</label>
            <input class="field" id="phone" name="phone" type="tel" required maxlength="30" value="{{ old('phone', $p?->phone) }}" placeholder="+255 700 000 000"></div>
    </div>
    <label for="specialty">Specialty <span class="muted">(optional)</span></label>
    <input class="field" id="specialty" name="specialty" maxlength="160" value="{{ old('specialty', $p?->specialty) }}" placeholder="e.g. Residential rentals">
    <label for="areas">Areas covered <span class="muted">(optional)</span></label>
    <input class="field" id="areas" name="areas" maxlength="500" value="{{ old('areas', $p?->areas) }}" placeholder="e.g. Masaki, Oyster Bay, Mbezi Beach">
    <label for="bio">Bio <span class="muted">(optional, up to 2,000 characters)</span></label>
    <textarea id="bio" name="bio" rows="6" maxlength="2000">{{ old('bio', $p?->bio) }}</textarea>
    <label for="photo">Photo <span class="muted">(JPG, PNG or WebP, up to 5 MB)</span></label>
    @if ($p?->photoUrl())
        <img src="{{ $p->photoUrl() }}" alt="Current photo" class="avatar">
        <label class="check"><input type="checkbox" name="remove_photo" value="1"> Remove this photo</label>
    @endif
    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp">
    <button class="btn" type="submit">Save details</button>
</form>
