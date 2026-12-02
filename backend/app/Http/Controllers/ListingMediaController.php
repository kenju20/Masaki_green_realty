<?php

namespace App\Http\Controllers;

use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\PropertyVideo;
use App\Support\ActivityLog;
use App\Support\ImageProcessor;
use App\Support\UploadLimits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Photos and videos of a listing (B6), for agents (own listings, not archived) and admins.
 * Photos: up to 30, 15 MB each, JPG/PNG/WebP → WebP 800 + 1600 px; cover, order, caption, ALT.
 * Videos: up to 3, 100 MB each, MP4/WebM/MOV, stored as uploaded (DEC-034, DEC-093).
 * An agent's media change on a live listing sends it back for approval (DEC-090, DEC-094).
 * Uploads: when the hosting's PHP limit is lower, that lower size is the limit (UploadLimits).
 * The upload forms send with a progress bar (staff.js, DEC-125); those requests get JSON back.
 */
class ListingMediaController extends Controller
{
    public const MAX_PHOTO_KB = 15360;

    public const MAX_PHOTOS_PER_UPLOAD = 15;

    public function storePhotos(Request $request, Property $listing): RedirectResponse|JsonResponse
    {
        $this->authorizeListing($request, $listing);
        $max = UploadLimits::mb(UploadLimits::photoBytes());
        $request->validate([
            'photos' => ['required', 'array', 'max:'.self::MAX_PHOTOS_PER_UPLOAD],
            'photos.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.intdiv(UploadLimits::photoBytes(), 1024)],
        ], [
            'photos.required' => 'Choose at least one photo.',
            'photos.max' => 'Upload up to '.self::MAX_PHOTOS_PER_UPLOAD.' photos at a time.',
            'photos.*.max' => 'Each photo must be '.$max.' or smaller.',
            'photos.*.mimes' => 'Photos must be JPG, PNG or WebP.',
            'photos.*.image' => 'Photos must be JPG, PNG or WebP.',
            'photos.*.file' => 'A photo did not arrive. It may be larger than '.$max.'. Try again with a smaller photo.',
            'photos.*.uploaded' => 'A photo did not arrive. It may be larger than '.$max.'. Try again with a smaller photo.',
        ]);
        $files = $request->file('photos');
        $count = $listing->images()->count();
        if ($count + count($files) > PropertyImage::MAX_PER_LISTING) {
            throw ValidationException::withMessages(['photos' => 'A listing can have up to '.PropertyImage::MAX_PER_LISTING.' photos. It has '.$count.' now.']);
        }

        $order = (int) $listing->images()->max('sort_order');
        $hasCover = $listing->images()->where('is_cover', true)->exists();
        foreach ($files as $file) {
            $saved = ImageProcessor::store($file->getRealPath(), $listing->mediaDir(), ImageProcessor::LISTING_SIZES, null, 'photos');
            $img = new PropertyImage(['alt' => $listing->title()]);
            $img->path = $saved['path'];
            $img->width = $saved['width'];
            $img->height = $saved['height'];
            $img->sort_order = ++$order;
            $img->is_cover = ! $hasCover;
            $hasCover = true;
            $listing->images()->save($img);
        }
        $this->changed($request, $listing, 'property.photos_added', ['count' => count($files)]);

        return $this->done($request, count($files) === 1 ? 'Photo added.' : count($files).' photos added.');
    }

    public function updatePhoto(Request $request, Property $listing, PropertyImage $photo): RedirectResponse
    {
        $this->authorizeMedia($request, $listing, $photo);
        $data = $request->validate(['caption' => ['nullable', 'string', 'max:200'], 'alt' => ['nullable', 'string', 'max:200']]);
        $photo->fill(['caption' => $data['caption'] ?? null, 'alt' => ($data['alt'] ?? null) ?: $listing->title()])->save();
        $this->changed($request, $listing, 'property.photo_updated', ['photo_id' => $photo->id]);

        return back()->with('status', 'Photo details saved.');
    }

    public function coverPhoto(Request $request, Property $listing, PropertyImage $photo): RedirectResponse
    {
        $this->authorizeMedia($request, $listing, $photo);
        DB::transaction(function () use ($listing, $photo) {
            $listing->images()->update(['is_cover' => false]);
            $photo->forceFill(['is_cover' => true])->save();
        });
        $this->changed($request, $listing, 'property.cover_changed', ['photo_id' => $photo->id]);

        return back()->with('status', 'Cover photo set.');
    }

    public function movePhoto(Request $request, Property $listing, PropertyImage $photo): RedirectResponse
    {
        $this->authorizeMedia($request, $listing, $photo);
        $dir = $request->input('direction') === 'up' ? -1 : 1;
        $list = $listing->images()->get()->values();
        $i = $list->search(fn ($p) => $p->id === $photo->id);
        $j = $i + $dir;
        if ($j >= 0 && $j < $list->count()) {
            DB::transaction(function () use ($list, $i, $j) {
                foreach ($list as $k => $p) { // renumber so the order is always 1..n
                    $p->sort_order = $k + 1;
                }
                [$list[$i]->sort_order, $list[$j]->sort_order] = [$list[$j]->sort_order, $list[$i]->sort_order];
                $list->each->save();
            });
            $this->changed($request, $listing, 'property.photos_reordered');
        }

        return back();
    }

    public function destroyPhoto(Request $request, Property $listing, PropertyImage $photo): RedirectResponse
    {
        $this->authorizeMedia($request, $listing, $photo);
        $wasCover = $photo->is_cover;
        $photo->deleteFiles();
        $photo->delete();
        if ($wasCover) {
            $listing->images()->first()?->forceFill(['is_cover' => true])->save();
        }
        $this->changed($request, $listing, 'property.photo_deleted', ['photo_id' => $photo->id]);

        return back()->with('status', 'Photo deleted.');
    }

    public function storeVideo(Request $request, Property $listing): RedirectResponse|JsonResponse
    {
        $this->authorizeListing($request, $listing);
        $max = UploadLimits::mb(UploadLimits::videoBytes());
        $request->validate([
            'video' => ['required', 'file', 'mimetypes:'.implode(',', PropertyVideo::MIMES), 'max:'.intdiv(UploadLimits::videoBytes(), 1024)],
            'caption' => ['nullable', 'string', 'max:200'],
        ], [
            'video.required' => 'Choose a video. If you chose one, it may be larger than '.$max.'.',
            'video.max' => 'Videos must be '.$max.' or smaller.',
            'video.mimetypes' => 'Videos must be MP4, WebM or MOV.',
            'video.file' => 'The video did not arrive. It may be larger than '.$max.'. Try a shorter or smaller video.',
            'video.uploaded' => 'The video did not arrive. It may be larger than '.$max.'. Try a shorter or smaller video.',
        ]);
        if ($listing->videos()->count() >= PropertyVideo::MAX_PER_LISTING) {
            throw ValidationException::withMessages(['video' => 'A listing can have up to '.PropertyVideo::MAX_PER_LISTING.' videos.']);
        }
        $file = $request->file('video');
        $ext = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'][$file->getMimeType()] ?? 'mp4';
        $video = new PropertyVideo(['caption' => $request->input('caption')]);
        $video->path = $file->storeAs($listing->mediaDir().'/videos', Str::lower(Str::random(20)).'.'.$ext, 'uploads');
        $video->mime = $file->getMimeType();
        $video->size_bytes = $file->getSize();
        $video->sort_order = (int) $listing->videos()->max('sort_order') + 1;
        $listing->videos()->save($video);
        $this->changed($request, $listing, 'property.video_added', ['video_id' => $video->id]);

        return $this->done($request, 'Video added.');
    }

    public function destroyVideo(Request $request, Property $listing, PropertyVideo $video): RedirectResponse
    {
        $this->authorizeMedia($request, $listing, $video);
        $video->deleteFiles();
        $video->delete();
        $this->changed($request, $listing, 'property.video_deleted', ['video_id' => $video->id]);

        return back()->with('status', 'Video deleted.');
    }

    /** Upload finished: the progress-bar form gets JSON and reloads the page, which shows the message. */
    private function done(Request $request, string $message): RedirectResponse|JsonResponse
    {
        session()->flash('status', $message);
        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect' => url()->previous()]);
        }

        return back();
    }

    private function authorizeListing(Request $request, Property $listing): void
    {
        if ($request->route('area') === 'agent') {
            abort_unless($listing->agent_id === $request->user()->id, 404);
            abort_if($listing->publication === 'archived', 403, 'Archived listings cannot be changed. Contact an admin.');
        }
    }

    private function authorizeMedia(Request $request, Property $listing, PropertyImage|PropertyVideo $media): void
    {
        $this->authorizeListing($request, $listing);
        abort_unless($media->property_id === $listing->id, 404);
    }

    /** Log the change; an agent's change to a live listing sends it back for approval (DEC-094). */
    private function changed(Request $request, Property $listing, string $action, array $details = []): void
    {
        if ($request->route('area') === 'agent' && $listing->publication === 'published') {
            $listing->publication = 'pending_review';
            $listing->save();
            $details['resubmitted'] = true;
            session()->flash('warning', 'The listing is hidden until an admin approves this change.');
        }
        ActivityLog::record($request->user(), $action, $listing, $details);
    }
}
