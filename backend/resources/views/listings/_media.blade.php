{{-- Photos and videos of a listing (B6). $area is 'agent' or 'admin'. --}}
@php
    $photos = $listing->images;
    $videos = $listing->videos;
    $maxPhotos = \App\Models\PropertyImage::MAX_PER_LISTING;
    $maxVideos = \App\Models\PropertyVideo::MAX_PER_LISTING;
    // Upload limits (B22, DEC-125): the lower of the website's and the hosting's PHP limit
    $limits = \App\Support\UploadLimits::class;
    $photoBytes = $limits::bytes('photo');
    $videoBytes = $limits::bytes('video');
    $postBytes = $limits::serverPostBytes();
    $photosPerUpload = min(\App\Http\Controllers\ListingMediaController::MAX_PHOTOS_PER_UPLOAD, $maxPhotos - $photos->count());
@endphp
@if (request('upload_error') === 'too_large')
    <div class="alert alert-err" role="alert">That upload was too large for the server (limit {{ $limits::mb($postBytes) }} in total), so nothing was saved.</div>
@endif
<section class="panel media" id="photos">
    <h2 class="h2">Photos <span class="muted small">{{ $photos->count() }} of {{ $maxPhotos }}</span></h2>
    @if ($area === 'agent' && $listing->publication === 'published')
        <p class="alert alert-info small">This listing is live: adding, removing or reordering photos or videos hides it until an admin approves the change.</p>
    @endif
    @if ($photos->count() < $maxPhotos)
        {{-- data-upload: checked in the browser, then sent with a progress bar (public/js/staff.js, B22) --}}
        <form method="POST" action="{{ route($area.'.listings.photos.store', $listing) }}" enctype="multipart/form-data" class="upload-row"
              data-upload="photos" data-max-bytes="{{ $photoBytes }}" data-max-total="{{ $postBytes }}" data-max-files="{{ $photosPerUpload }}"
              data-exts="jpg,jpeg,png,webp" data-types="JPG, PNG or WebP">@csrf
            <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required aria-label="Choose photos">
            <button class="btn btn-inline" type="submit">Upload photos</button>
        </form>
        <p class="muted small">JPG, PNG or WebP, up to {{ $limits::mb($photoBytes) }} each and {{ $photosPerUpload }} at a time. Photos are resized for the website automatically; the first one becomes the cover.@if ($limits::serverIsLower('photo'))
            <br><strong>The server's upload limit is {{ $limits::mb($photoBytes) }} (the website allows {{ $limits::mb($limits::ownBytes('photo')) }}).</strong>@endif</p>
    @endif
    @if ($photos->isEmpty())
        <p class="empty">No photos yet.</p>
    @else
        <ol class="photo-grid">
            @foreach ($photos as $i => $photo)
                <li class="photo-card @if ($photo->is_cover) cover @endif">
                    <img src="{{ $photo->url(800) }}" alt="{{ $photo->alt }}" width="{{ min(800, $photo->width ?? 800) }}" loading="lazy">
                    <div class="photo-tools">
                        @if ($photo->is_cover)
                            <span class="badge badge-featured">Cover</span>
                        @else
                            <form method="POST" action="{{ route($area.'.listings.photos.cover', [$listing, $photo]) }}">@csrf<button class="link" type="submit">Make cover</button></form>
                        @endif
                        <span class="spacer"></span>
                        <form method="POST" action="{{ route($area.'.listings.photos.move', [$listing, $photo]) }}">@csrf<input type="hidden" name="direction" value="up">
                            <button class="icon" type="submit" aria-label="Move photo {{ $i + 1 }} earlier" @disabled($loop->first)>↑</button></form>
                        <form method="POST" action="{{ route($area.'.listings.photos.move', [$listing, $photo]) }}">@csrf<input type="hidden" name="direction" value="down">
                            <button class="icon" type="submit" aria-label="Move photo {{ $i + 1 }} later" @disabled($loop->last)>↓</button></form>
                        <form method="POST" action="{{ route($area.'.listings.photos.destroy', [$listing, $photo]) }}" data-confirm="Delete this photo?">@csrf @method('DELETE')
                            <button class="icon danger" type="submit" aria-label="Delete photo {{ $i + 1 }}">✕</button></form>
                    </div>
                    <form method="POST" action="{{ route($area.'.listings.photos.update', [$listing, $photo]) }}" class="photo-text">@csrf @method('PUT')
                        <input name="caption" value="{{ $photo->caption }}" maxlength="200" placeholder="Caption (optional)" aria-label="Caption for photo {{ $i + 1 }}">
                        <input name="alt" value="{{ $photo->alt }}" maxlength="200" placeholder="Describe the photo for screen readers" aria-label="ALT text for photo {{ $i + 1 }}">
                        <button class="link" type="submit">Save text</button>
                    </form>
                </li>
            @endforeach
        </ol>
    @endif
</section>
<section class="panel media" id="videos">
    <h2 class="h2">Videos <span class="muted small">{{ $videos->count() }} of {{ $maxVideos }}</span></h2>
    @if ($videos->count() < $maxVideos)
        <form method="POST" action="{{ route($area.'.listings.videos.store', $listing) }}" enctype="multipart/form-data" class="upload-row"
              data-upload="video" data-max-bytes="{{ $videoBytes }}" data-max-total="{{ $postBytes }}" data-max-files="1"
              data-exts="mp4,webm,mov" data-types="MP4, WebM or MOV">@csrf
            <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime" required aria-label="Choose a video">
            <input name="caption" maxlength="200" placeholder="Caption (optional)" aria-label="Video caption">
            <button class="btn btn-inline" type="submit">Upload video</button>
        </form>
        <p class="muted small">MP4, WebM or MOV, up to {{ $limits::mb($videoBytes) }}. Videos are stored as uploaded.@if ($limits::serverIsLower('video'))
            <br><strong>The server's upload limit is {{ $limits::mb($videoBytes) }} (the website allows {{ $limits::mb($limits::ownBytes('video')) }}).</strong>@endif</p>
    @endif
    @foreach ($videos as $video)
        <div class="video-row">
            <video src="{{ $video->url() }}" controls preload="metadata" width="320"></video>
            <div>
                <strong>{{ $video->caption ?: 'Video' }}</strong>
                <div class="muted small">{{ strtoupper(pathinfo($video->path, PATHINFO_EXTENSION)) }} · {{ number_format(($video->size_bytes ?? 0) / 1048576, 1) }} MB</div>
                <form method="POST" action="{{ route($area.'.listings.videos.destroy', [$listing, $video]) }}" data-confirm="Delete this video?">@csrf @method('DELETE')
                    <button class="link danger" type="submit">Delete video</button></form>
            </div>
        </div>
    @endforeach
</section>
