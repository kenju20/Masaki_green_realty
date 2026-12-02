# Spec — Listing videos, upload progress, card photo carousel (B22)

Status: **approved, not built** (DEC-125, Alex, 2026-12-02). For the build agent.
Follow AGENTS.md: tell Alex what you will build before you start, build on branch `section/f-b22-listing-media`, one pull request, then stop and wait.

> **Scope rule (Alex, 2026-12-02): the website works properly. Change only what these three fixes need.** No refactoring, renaming, restyling, dependency, settings, hosting or database changes, and no "while I'm here" improvements. Every other page, form and feature must keep working exactly as it does now. If something outside these three fixes looks wrong, report it to Alex instead of changing it.

Alex's request (2 Dec 2026), word for word:
> 1. Fix listing videos not displaying
> 2. When uploading listing photos and videos should have uploading process...and warning for unsupported or more than required mbs.
> 3. Photos should be able to auto display...and can be scrolled left and right. Without requiring clients to go to detail.

## 1. Fix: listing videos not displaying
**Cause (checked in the code, 2026-12-02):** videos upload and are saved correctly (B6, `ListingMediaController::storeVideo`), the staff pages play them (`backend/resources/views/listings/_media.blade.php`), and the public API already returns them (`PropertyPresenter::detail()` → `videos: [{url, mime, caption}]`; `src/lib/listings.js` keeps them as `p.videos`). But **the React property page `src/pages/PropertyDetail.jsx` never renders `p.videos`**, so visitors never see them.

**Fix:**
- Add a **Videos** section on the property page, right under the photo gallery (hidden when a listing has no videos). One player per video, with its caption.
- Player: a video element with `controls`, `playsInline`, `preload="metadata"`, `src` = the video URL. **Leave out the `type` attribute**, so browsers that can play an iPhone `.mov` (H.264) do; if a browser can't play a file (`onError`), show "This browser can't play this video here. Open the video" with a link to the file.
- The content security policy already allows it (`media-src 'self'`, `SecurityHeaders.php`); `public/uploads/.htaccess` serves video files. No change needed there.

**Live PHP limits (checked):** Alex sent a cPanel screenshot on 2026-12-02 (MultiPHP INI Editor, masakigreenrealty.co.tz): `upload_max_filesize = 256M`, `post_max_size = 260M`, `memory_limit = 512M`, `max_execution_time = 300`. These meet DEPLOYMENT §2.1, so **the PHP limits are not what stops videos**; the cause is the missing player above. The site runs **PHP 8.3** on purpose (DEC-126); B22 must work on it.

## 2. Upload progress and warnings (staff listing forms)
Where: Admin and Agent > listing > Photos and Videos (`listings/_media.blade.php`, `ListingMediaController`, `public/js/staff.js`, `public/css/staff.css`).

**Limits stay as decided (DEC-093):** photos JPG/PNG/WebP up to 15 MB each, up to 15 per upload, 30 per listing; videos MP4/WebM/MOV up to 100 MB, 3 per listing.

**Server limit:** the real limit is the **lower** of the website's limit and PHP's `upload_max_filesize` / `post_max_size` (read with `ini_get`, e.g. in a small `App\Support\UploadLimits` helper). Use that number in the form's help text, the browser check and the server's validation messages. When PHP's limit is lower, the form says so: "The server's upload limit is 2 MB (the website allows 100 MB)."

**Before sending (browser, `staff.js`, no inline script — DEC-120, no new packages):**
- When files are chosen, check each one's **type** (by extension: jpg/jpeg/png/webp, or mp4/webm/mov), **size**, the **number of photos** (up to 15 at a time and the room left in the listing) and the **total size** of the upload against `post_max_size`.
- Problems appear in red right under the form, naming the file: `"tour.avi" is not a supported file. Use MP4, WebM or MOV.` / `"walkthrough.mp4" is 140 MB. The limit is 100 MB per video. Try a shorter video, or export it at a lower quality (for example 1080p).` The Upload button is greyed out until the choice is fixed.

**While sending:** send the form with XHR (FormData) and show a **progress bar with percent and MB** ("Uploading 3 photos… 42% (12 MB of 28 MB)"). At 100% show "Preparing the photos for the website…" (photos are resized on the server) or "Saving the video…". Disable the button and warn before leaving the page while uploading. When done, reload the page so the new photo/video and the "Photo added" message show.

**Server side (`ListingMediaController`):**
- Requests from the progress-bar form (`Accept: application/json`) get JSON back: `{message}` on success (flash the same message for the reload), the usual 422 `{errors}` on validation errors.
- Validation `max:` uses the effective limit; messages give the real number. Add plain messages for a file that did not arrive (PHP rejected it as too big): "The video did not arrive. It may be larger than 100 MB."
- An upload larger than `post_max_size` (`PostTooLargeException`, thrown before the session starts): JSON 413 with a plain message for the progress form; otherwise redirect back to the page with `?upload_error=too_large` and show "That upload was too large for the server (limit … in total), so nothing was saved." Never Laravel's error page.
- Without JavaScript the forms still work as today.

## 3. Photo carousel on listing cards
Where: the listing card (`PropertyCard` in `src/components/Widgets.jsx`), used on Home, Properties, Similar properties and the "no longer listed" page.

- **API:** the card shape (`PropertyPresenter::card()`) gains `photos`: up to **10** photos, **cover first**, then the listing's order, each `{url_800, url_1600, alt}`. Images are already eager-loaded for cards, so no extra queries. `src/lib/listings.js` uses `c.images ?? c.photos ?? [c.cover]` for the gallery.
- **Browsing:** swipe left/right on phones (the browser's own horizontal scrolling with CSS scroll-snap: feels native, no package), **arrows** on computers (shown on hover/focus, always shown on touch screens), **dots** showing which photo is on screen (up to 10).
- **Auto display:** moves to the next photo every **4 seconds** (to confirm, §6) while the card is at least 60% on screen and the browser tab is visible; a small random offset so a page of cards doesn't change all at once. Pauses while the pointer is over the card; **stops for good on that card once the visitor uses the arrows or swipes**; off when the device asks for "reduce motion". Loops back to the first photo.
- **Data:** load only the photo shown plus the next one; the rest load as the visitor reaches them.
- Tapping the photo still opens the listing; the arrows don't. Badges (For sale, Featured, New), the heart and Compare keep working. Remove the old hover zoom on the card photo (it fights the sliding).
- Accessibility: arrows have labels ("Previous photo", "Next photo"); no live announcements while auto-advancing.

## 4. Tests (Laravel feature tests; add to the B19 browser suite)
- Upload with `Accept: application/json`: 200 JSON with the message; the next page load shows it. Wrong type: 422 with "Videos must be MP4, WebM or MOV." Valid MP4: 200.
- The edit page carries the limits for the browser check (form data attributes) and the help text shows the effective limit.
- An upload over `post_max_size` (fake `CONTENT_LENGTH`): redirect with `upload_error=too_large` and the message on the page; 413 JSON for the progress form.
- `ini_get` size parsing ("2M", "1G", "512K", "").
- API card: `photos` in the right order (cover first), at most 10.
- Browser: choose a PDF in the video form → warning, button disabled; choose a too-big file → size warning; upload a small MP4 → progress bar, then "Video added."; the public property page shows the Videos section and the video plays; on Properties the card dot moves after ~4 s, the arrow moves it without opening the listing, swipe works at phone width; no script or content-security-policy errors.
- All existing tests, lint (0 warnings) and the browser suite still pass.

## 5. Delivering the update to the live site (no SSH, no Composer)
A **small update** (DEPLOYMENT §3a), **no database change** (no SQL file), `vendor` unchanged. Version **1.1.1** (or as Alex prefers).
**Different from B21: the React website changes** (items 1 and 3). DEPLOYMENT §3a says a website change means a full release; §6 Q3 asks Alex which way. If a small update: the files must include the rebuilt website, i.e. after `npm run build:release`, **`backend/resources/spa/`** (→ `masaki-app/resources/spa/`, whole folder) and **`backend/public/assets/`** (→ `public_html/assets/`, new files; old ones may stay), besides the changed PHP, Blade, `staff.js` and `staff.css` files.
In the pull request **and** in `plan/docs/updates/1.1.1-listing-media.md`, give:
1. The exact list of changed files with where each goes on the server.
2. PHP limits: already correct on the live site (§1, checked 2026-12-02). Only repeat the check if the update notes are reused for another server.
3. The cache step: delete `masaki-app/bootstrap/cache/*.php`, then Super admin > Settings > Clear cache. Browsers: Ctrl+F5.
4. A short check list after updating (the browser checks in §4, done by hand).
As with B21, also put an upload kit in the project folder `deployment/update-1.1.1-listing-media/` (files zip in the server's folder layout, extracted in `/home/CPUSER`, plus `UPDATE_STEPS.md` in plain steps).
Update DECISIONS (only if Alex changes something), CHANGELOG, PROGRESS, BUILD_PLAN, MASTER_CHECKLIST and DEPLOYMENT §2.1/§3a where the steps differ.

## 6. Questions the build agent confirms with Alex before building
Ask once, in the pre-build message; use the recommendation if Alex agrees:
1. Card photos move on every **4 seconds** (recommended), 6 seconds, or no auto-advance (arrows and swipe only)?
2. Up to **10 photos** per card (recommended; keeps pages light), or all photos?
3. Deliver as a **small update that includes the rebuilt website files** (recommended: no database change, faster), or as a full release (DEPLOYMENT §3)?
