@extends('admin.layout')
@section('title', 'Settings')
@section('content')
<h1 class="h1">Settings</h1>
<p class="muted small">Company details used in emails straight away, and on the website once its pages read them (F26). Passwords and keys are never kept here: they stay in the server's <code>.env</code> file.</p>
@error('cache')<p class="alert alert-error">{{ $message }}</p>@enderror
<div class="grid-2 wide-left">
    <form method="POST" action="{{ route('admin.settings.update') }}" class="panel">
        @csrf @method('PUT')
        <h2 class="h2">Company details</h2>
        @foreach (\App\Http\Controllers\Admin\SettingsController::FIELDS as $key => $label)
            <label for="{{ $key }}">{{ $label }}</label>
            <input class="field" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $values[$key] ?? '') }}" maxlength="300" @if ($key !== 'tagline') required @endif
                   @if ($key === 'whatsapp_number') inputmode="numeric" placeholder="255657633698" @endif @if (str_ends_with($key, 'email')) type="email" @endif>
            @if ($key === 'whatsapp_number')<p class="muted small">Digits only, with the country code. Used for every WhatsApp button (DEC-038).</p>@endif
            @if ($key === 'public_email')<p class="muted small">The only address shown on the website (DEC-049). Enquiries still go to the right mailbox (sales@, rentals@…).</p>@endif
            @error($key)<span class="field-err">{{ $message }}</span>@enderror
        @endforeach
        <h2 class="h2 gap-top">Social media pages</h2>
        <p class="muted small">Full page addresses starting with https://. Only networks with an address get an icon on the website (DEC-113).</p>
        @foreach (\App\Http\Controllers\Admin\SettingsController::SOCIAL as $key => $label)
            <label for="social-{{ $key }}">{{ $label }}</label>
            <input class="field" type="url" id="social-{{ $key }}" name="social[{{ $key }}]" value="{{ old("social.$key", $values['social_links'][$key] ?? '') }}" maxlength="255" placeholder="https://">
            @error("social.$key")<span class="field-err">{{ $message }}</span>@enderror
        @endforeach
        <button class="btn gap-top" type="submit">Save settings</button>
    </form>
    <div class="panel actions">
        <h2 class="h2">After an update</h2>
        <p class="small">Press this after uploading a new release (DEPLOYMENT.md §3), or if a change doesn't show. It clears the site's stored copies of settings, pages and routes. Your data and uploads are not touched.</p>
        <form method="POST" action="{{ route('admin.settings.clear-cache') }}">@csrf
            <button class="btn btn-line" type="submit">Clear cache</button>
        </form>
    </div>
</div>
@endsection
