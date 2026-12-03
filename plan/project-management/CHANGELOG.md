# Changelog — Masaki Green Realty

Newest first. Records approved changes to requirements and documentation (and later, code).

## 2026-12-03 (B22 merged and released)
- PR #58 merged after all checks passed: Laravel tests on PHP 8.3/8.5 with SQLite and MariaDB, browser tests, and the release zip install test.
- Release **v1.1.1** published on GitHub on Kennedy's instruction; the workflow attaches `masaki-green-realty-v1.1.1.zip`. Not yet installed on the live site: see `plan/docs/updates/1.1.1-listing-media.md` (backup first, no SQL).
- PROGRESS, MASTER_CHECKLIST and BUILD_PLAN mark B22 done.

## 2026-12-03 (B22 listing videos, upload progress, card photo carousel — built, in review)
- Pre-build questions (spec §6) answered by Kennedy for Alex: photos move on every **4 seconds**; up to **10 photos** per card; delivered as a **full release** (not the recommended small update). Recorded in DEC-125's notes; no decision changed.
- Built on branch `section/f-b22-listing-media` (closed PR #56 used as reference only, not merged):
  - **Videos on the property page:** a Video(s) section under the photos (`PropertyDetail.jsx`). It has no `type` attribute, so iPhone `.mov` files play where the browser can; if a browser can't play a file, it shows an "Open the video" link.
  - **Upload limits:** new `App\Support\UploadLimits` uses the lower of the website's limit and PHP's `upload_max_filesize` / `post_max_size`. That number is used in the help text, the browser check and the server messages. A lower server limit is stated on the form.
  - **Browser checks and progress** (`public/js/staff.js`, `staff.css`; no inline script, no package): type, size, photo count (room left in the listing) and total size are checked when files are chosen. Problems show in red, and the button is greyed out until the choice is fixed. While sending, a progress bar shows % and MB, then "Preparing the photos for the website…" or "Saving the video…". Leaving the page during an upload asks first. When done, the page reloads with the message.
  - **Server:** the progress form gets JSON (`{message}`, or 422 `{errors}`). A file that did not arrive gets a plain message. An upload over `post_max_size` gets 413 JSON, or a redirect with `?upload_error=too_large` and a plain message on the page, never Laravel's error page. Without JavaScript the forms work as before.
  - **Card photo carousel:** the API card gains `photos` (up to 10, cover first). New `src/components/CardPhotos.jsx`:
    - scroll-snap swipe, arrows (hover/focus; always on touch screens), dots;
    - auto-advance every 4 s while the card is at least 60% on screen and the tab is visible, with a random offset per card;
    - pauses on hover, stops for good once used, off with reduced motion;
    - only the shown and the next photo load.

    The old hover zoom on card photos is removed (the spec asks for this).
- **Release 1.1.1:** `VERSION`/`package.json`. No SQL file, `vendor` unchanged. Update notes: `plan/docs/updates/1.1.1-listing-media.md`. DEPLOYMENT §3 step 4 notes that 1.1.1 has no SQL file.
- **Tested:**
  - 5 new Laravel tests in `ListingMediaTest`: JSON upload and the message on the next page, 422 wrong type, the limits on the form (including a lower server limit), the too-large upload (redirect and 413), and `ini_get` size parsing. One new test in `PublicListingsApiTest` (card photos: order, at most 10). All 339 Laravel tests pass on PHP 8.3.
  - New browser test `e2e/listing-media.spec.js` on desktop and phone. It covers the PDF warning with the button disabled, the too-big warning, and a small MP4 that uploads with the progress bar, then shows "Video added." and plays on the property page. It also covers the card dot moving after about 4 s, the arrow (desktop) or a real touch swipe (phone) changing the photo without opening the listing, auto-advance stopping once used, and tapping opening the listing. No script or content-security-policy errors. All 36 browser tests pass. `npm run lint` is clean.

## 2026-12-02 (B22 listing videos, upload progress, card photo carousel — approved, not built)
- Asked by Alex: fix listing videos not displaying; upload progress and warnings for unsupported or too-large files; photos on listing cards that move on by themselves and can be swiped left and right.
- Cause of the video bug found: the React property page (`src/pages/PropertyDetail.jsx`) never renders the videos the API returns. Alex's cPanel screenshot confirms the live PHP limits (upload 256M, post 260M, memory 512M, execution 300 s), so they are not the cause. It also shows PHP 8.3, which Alex chose on purpose (DEC-126, one line; no other docs changed). Scope rule added to the spec: change only what the three fixes need.
- Recorded DEC-125. New spec for the build agent: `plan/docs/LISTING_MEDIA_SPEC.md`. BUILD_PLAN: B22 in Phase F. PROGRESS: B22 planned. No code changed (Alex: the build agent does it).

## 2026-11-30 (B21 typed locations on listings — built, in review)
- Pre-build questions (spec §10) answered by Kennedy for Alex: "yes" to all three recommendations: a new area's City and Region start as Dar es Salaam; a listing with an unreviewed location can't be approved until the location is reviewed; agents see reviewed locations plus their own. No decision changed, so no new DEC entry.
- Built on branch `section/f-b21-typed-locations`:
  - **Database:** `locations.is_reviewed` and `locations.created_by` (migration + `upgrade-b21-locations.sql`); `schema.sql` regenerated on MariaDB 10.11.
  - **Listing form:** the Location select becomes an accessible type-to-search box in `public/js/staff.js`. It works without JavaScript.
  - **Search route:** `GET /admin|agent/locations/search` (staff only, 60/min).
  - **Saving:** new areas are saved with the listing in one transaction. Names that differ only in capitals or spaces count as the same (shared `App\Support\Locations`, also used by Admin > Lists > Locations). A switched-off match: admins can switch it back on, agents get a message.
  - **Review:** Admin > Lists > Locations > Needs review (approve, rename, merge into a reviewed location). The count appears on the admin home page. Activity log entries were added.
  - **Approval rule:** a listing can't be approved while its location is unreviewed. An admin also can't move a live listing to an unreviewed location.
  - **Public filters:** `/api/property-filters` lists reviewed locations only.
  - **Stylesheet:** a version stamp on `staff.css`, so browsers load the new styles.
- **Release 1.1.0:** `VERSION`/`package.json` set to 1.1.0. `scripts/release.sh` and the release notes now ship `upgrade-*.sql` in the release's `sql/` folder.
- **Tested:**
  - 19 new Laravel tests (`LocationPickerTest`); all 334 Laravel tests pass.
  - New browser test `e2e/staff-locations.spec.js`, desktop and phone, keyboard only, plus a no-JavaScript check. All 32 browser tests pass.
  - `npm run lint` clean.
  - The upgrade SQL was imported into a 1.0.0 database: the result matches a fresh `schema.sql`, and a second import is refused.
- **Docs:** update notes `plan/docs/updates/1.1.0-b21-typed-locations.md` (changed files with server paths, SQL, cache step, checks), DATABASE_SCHEMA, DEPLOYMENT §1 and §3, TEST_PLAN, API, BUILD_PLAN, PROGRESS, MASTER_CHECKLIST, backend README, sql README, spec status.

## 2026-11-30 (B21 typed locations on listings — approved, not built)
- Problem reported by Alex: on the listing form, super admins, admins and agents can only pick one of the predefined locations.
- Recorded DEC-124 (approved by Alex: "Yes"); DEC-064 marked Partly superseded.
- New spec for the build agent: `plan/docs/LOCATION_PICKER_SPEC.md` (type-to-search location box with "Add new", duplicate check ignoring capitals and spaces, unreviewed agent-added locations with approve, rename and merge, same list for search and filters, delivery as a small update with the exact files, an SQL file and the cache step).
- DEPLOYMENT.md: new §3a for small updates. BUILD_PLAN: new Phase F with B21. PROGRESS: B21 planned. No code changed.

## 2026-11-27 (Deployment fix: where to extract the app zip — in review)
- Found while checking the v1.0.0 release against DEPLOYMENT.md: `masaki-app.zip` already contains the folder `masaki-app/` (`scripts/release.sh` step 7, and `scripts/release-install-test.sh` extracts it in the home folder), but DEPLOYMENT §2.2 and the release notes said to create `/home/CPUSER/masaki-app` and extract inside it, which gives `masaki-app/masaki-app`. Approved by Alex ("Yes").
- DEPLOYMENT §2.2: unzip the release first, turn on Show Hidden Files, extract `masaki-app.zip` in `/home/CPUSER`, copy `public` including `.htaccess`. §2.10 (staging) and §3 (updates) changed the same way. `scripts/release-notes.template.md` matches. No code or release changed; the v1.0.0 zip's RELEASE_NOTES.md still has the old wording until the next release.
- No decision changed, so no new DEC entry. PROGRESS updated.

## 2026-11-27 (B20 follow-up: publish on GitHub's website — in review)
- B20 merged into main (PR #51). Pushing the tag v1.0.0 from the development workspace was refused by GitHub (403: this workspace may not push tags); the local tag was removed and no Release was made.
- Recorded DEC-123 (Releases are published on GitHub's website; approved with "A,go").
- `.github/workflows/release.yml` now also runs when a Release is published on the website, and its publish step attaches the zip, checksum and notes to an existing Release (or creates it when the tag was pushed with Git). Both cases were checked with a stand-in for the `gh` command. DEPLOYMENT §1 and GO_LIVE §2 describe the website steps.

## 2026-11-27 (B20 release — merged)
- F25 merged into main (PR #50).
- Recorded DEC-122 (release zip, GitHub Release on a version tag, private app keys, staging test install, go-live checklist; approved with "both choices i pick A and go").
- Built B20 on branch `section/e-b20-release`: version 1.0.0 (`VERSION`, `package.json`); `scripts/release.sh` (`npm run release`) with a safety check for secrets and development files; `scripts/release-notes.template.md`; `scripts/release-install-test.sh` (installs the zip in the cPanel layout from its own `.sql` files with live settings and checks it); `.github/workflows/release.yml` (build, install test on PHP 8.5 and 8.3 with MariaDB 10.11, publish on a `v*` tag); `plan/docs/GO_LIVE.md`; DEPLOYMENT §1 (building a release, the app key) and new §2.10 (staging).
- Tested: the zip built here passed its safety check (no `.env`, key, passwords, logs, tests, test accounts or dev packages) and the install test (all checks: counts after import, 14 pages, 404, page source, API, photos, brochure, robots, sitemap, security policy, plain errors, Super admin sign-in, no PHP errors).
- Docs: DECISIONS, BUILD_PLAN, BACKEND_CHECKLIST §20, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-002), TASK_TRACKER (T-006, new T-013, T-014), README.

## 2026-11-27 (F25 remove sample content — merged)
- B19 merged into main (PR #49). All GitHub checks passed on the first run, including PHP 8.5.13.
- Built F25 on branch `section/e-f25-remove-samples` (approved with "go"):
  - `src/data/properties.js` keeps only the category list; the old built-in listing data, including the 7 SMP sample listings, is gone. Their text was still being shipped in the release script file.
  - Bundled listing photos cut from 115 files to the 11 still used (Home, Services tiles, About); release assets went from 8.6 MB (127 files) to 2.0 MB (25 files). The originals stay in `plan/assets/photos-original/` for the real-listings import; `scripts/photos_to_webp.py` now converts only the kept photos.
  - Removed the unused "Sample listing" badges and notes, the sample price branch and the old preview-banner and sample styles. The "Artist's impression" note stays.
  - `scripts/build-release.mjs` now fails if sample content (SMP references, "Sample listing", the banner or the old brochure demonstration note) appears in the built site; a new browser test checks the pages and that every photo on Home, Services and About loads.
- Tests: 315 Laravel tests and 28 browser runs pass; lint 0 warnings. Screenshots: `plan/docs/build-evidence/f25/`.
- Docs: BUILD_PLAN, FRONTEND_REVIEW (item 13 done), PROGRESS, MASTER_CHECKLIST, README.

## 2026-11-27 (B19 testing — merged)
- B18 merged into main (PR #48).
- Recorded DEC-121 (browser tests with the development-only `@playwright/test`, GitHub Actions; approved with "two choices both i pick A and go").
- Built B19 on branch `section/e-b19-testing`: `e2e/visitor-journeys.spec.js` (13 journeys × desktop and phone), `playwright.config.js`, `scripts/e2e-prepare.sh`, `database/seeders/EndToEndSeeder.php` (refuses to run on the live site), `scripts/ci-env.sh`, `.github/workflows/tests.yml` (Laravel on PHP 8.3 and 8.5, MariaDB 10.11, lint and build, browser tests); `plan/docs/TEST_PLAN.md` (coverage by area, manual test for a new install, rehearsal record).
- New Laravel tests: the schedule includes the brochure and privacy clean-ups, the no-cron fallback runs them, the browser-test data stays off the live site (315 tests).
- Fixed: a video test left a 100 MB temporary file behind on every run; tests no longer depend on the developer's own `.env` (sign-in domains, secure cookies) or on a built website.
- Rehearsed: the full Laravel suite on MariaDB 10.11 (passing); every CI job from a clean copy of the repository (passing); a server-like install built only from the release files, where all 27 checks of DEPLOYMENT §2.9 and TEST_PLAN §3 passed.
- Docs: DECISIONS, BUILD_PLAN, BACKEND_CHECKLIST §19, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-010 marked fixed in B12; K-001, K-012 updated), README files.

## 2026-11-27 (B18 security and privacy — merged)
- B17 merged into main (PR #47).
- Recorded DEC-120 (personal data requests, 24-month enquiry anonymising, 30-day unconfirmed sign-up deletion, content security policy; approved with "four choices i pick A for all and go"). Resolves K-025 and PROGRESS question 17.
- Built B18 on branch `section/e-b18-security`: `Admin\PersonalDataController` and `App\Support\PersonalData` (`/admin/personal-data`, Super admin only, gate `handle-personal-data`); `Enquiry::anonymise()`; `privacy:clean` (daily 03:30 and in the no-cron fallback); `SecurityHeaders` middleware (content security policy with a per-request nonce, X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS on the live site over https); staff page scripts moved to `public/js/staff.js` (`data-confirm`, `data-autosubmit`, listing form rules); `public/uploads/.htaccess`; role checks now run before record lookups, so outsiders get "not allowed" rather than a hint that a record exists.
- Tests: 311 Laravel tests passing (15 new in `SecurityTest` and `PersonalDataTest`, including a sweep of every admin and agent page for guests, clients, agents and admins; 2 older checks updated for the nonce); lint 0 warnings; release build; browser check: 11 public pages, admin and agent pages with no blocked content, staff scripts working, framing refused, the data tool search and download. Restore rehearsed locally (34 tables, matching counts, pages, photos, brochure and sign-in on the restored copy). Screenshots: `plan/docs/build-evidence/b18/`.
- Docs: DECISIONS, BUILD_PLAN, BACKEND_CHECKLIST §18, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES, TASK_TRACKER (T-012), DEPLOYMENT (§2.4, §2.8, §5), backend README.

## 2026-11-27 (B17 API notes — merged)
- B16 merged into main (PR #46).
- Recorded DEC-119 (API notes and one plain-words error shape; English messages for now; approved with "i pick A and go").
- Built B17 on branch `section/e-b17-api-notes`: `plan/docs/API.md` (basics, sign-in with Sanctum cookies, languages, prices, errors, all 33 addresses with who, limits and the page that uses each, listing search parameters); `App\Exceptions\ApiErrors` registered in `bootstrap/app.php` with messages in `backend/lang/en/api.php`; `src/lib/api.js` shows the server's message for failed loads.
- Tests: 296 Laravel tests passing (9 new in `ApiErrorsTest`, including a check that API.md lists exactly the routes); lint 0 warnings; release build; browser check: the unsubscribe page shows the server's message for a bad link. Screenshot: `plan/docs/build-evidence/b17/`.
- Docs: DECISIONS, BUILD_PLAN, BACKEND_CHECKLIST §17, PROGRESS, MASTER_CHECKLIST, backend README.

## 2026-11-27 (B16 PDF brochures — merged)
- B15 merged into main (PR #45).
- Recorded DEC-118 (server-made PDF brochures with dompdf for every listing visitors can open; approved with "BOTH CHOICES I PICK A,go").
- Built B16 on branch `section/e-b16-brochures`: added `dompdf/dompdf` 3.1.6 (LGPL-2.1); `App\Support\Brochure` (content, saved copies with a content fingerprint, photos cropped and embedded as JPEG), `BrochureController` at `/property/{slug}/brochure.pdf` (404 drafts, 410 removed listings, 20 per minute per visitor), layout `resources/views/brochure/property.blade.php` with a PNG copy of the logo, `brochures:clean` (daily 03:15, and in the no-cron fallback). The property page's two brochure buttons now download the PDF; the browser-made preview and its styles are removed.
- Tests: 287 Laravel tests passing (12 new in `BrochureTest`); lint 0 warnings; release build; browser check: the download on desktop and phone, and rendered pages of three brochures (rental with both currencies, "From" price, "Price on request"). Screenshots: `plan/docs/build-evidence/b16/`.
- Docs: DECISIONS, BUILD_PLAN, BACKEND_CHECKLIST §16, PROGRESS, MASTER_CHECKLIST, DEPLOYMENT (§2.4 storage, §2.8 cron table, backups), backend README.

## 2026-11-27 (B15 dashboards — merged)
- B14 merged into main (PR #44).
- Recorded DEC-117 (dashboards, My profile, agents edit their own details, staff accounts and activity log for the Super admin; approved with "ALL THREE CHOICES I CHOOSE A" and "GO").
- Built B15 on branch `section/e-b15-dashboards`: `Staff\DashboardController` and `DashboardStats` (admin and agent home pages), `Admin\UserController` and `StaffInvite` email (Users), `Admin\ActivityController` and `ActivityLabels` (Activity log in plain English), `Staff\ProfileController` and `AgentDetails` (My profile; the same details form on the admin agent page); the old placeholder dashboard removed. A suspended account is signed out on its next click (`EnsureRole`), and a changed password signs out other devices (Laravel's `AuthenticateSession` on web pages); both work with the file sessions used on the server.
- Tests: 275 Laravel tests passing (16 new in `DashboardTest`; 5 older tests now expect the sign-out redirect instead of a 403 for suspended accounts; test sign-ins start with a clean session check); lint 0 warnings; browser check on desktop and phone: both home pages, Users (invite), Activity log, My profile, suspending a signed-in Admin, and a password change signing out a second device. Screenshots: `plan/docs/build-evidence/b15/`.
- Docs: DECISIONS, BUILD_PLAN, BACKEND_CHECKLIST §15, PROGRESS, MASTER_CHECKLIST, DEPLOYMENT §2.9, backend README.

## 2026-11-27 (B14 SEO — merged)
- F26b merged into main (PR #43).
- Recorded DEC-116 (SEO tags and structured data, readable pages, sold/rented/archived rule, sitemap, robots by environment, advisory checklist; approved with "BOTH CHOICES A" and "GO").
- Built B14 on branch `section/e-b14-seo`: `App\Support\Seo\Seo` and `SeoPage` (tags, JSON-LD and readable HTML for property pages, Insights, articles, FAQ and legal pages); `SpaController::applySeo()`; `SeoController` for `/sitemap.xml` and `/robots.txt` (the static `robots.txt` files removed); the listings API answers 410 with similar listings for archived/deleted listings and the property page shows "This property is no longer listed"; `SeoCheck` checklist on the admin listing and article pages; React replaces the readable page on load (`src/main.jsx`); the GET helper keeps error details (`src/lib/api.js`).
- Tests: 259 Laravel tests passing (10 new in `SeoTest`; 5 older tests updated for the new 404/410 statuses); lint 0 warnings; release build; browser check with page code off (listing, article, FAQ), share tags, a gone listing on desktop and phone, and both admin checklists. Screenshots: `plan/docs/build-evidence/b14/`.
- Docs: DECISIONS, BUILD_PLAN, BACKEND_CHECKLIST §14, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-003 and K-028 fixed), DEPLOYMENT (§1 build, §2.9 checks, Search Console), TASK_TRACKER (T-011), backend README.

## 2026-11-26 (F26b company details from Settings — merged)
- F26a merged into main (PR #42).
- Recorded DEC-115 (company details from Settings on every page; approved with "GO").
- Built F26b on branch `section/e-f26b-company-details`: `CompanyProvider`/`useCompany` give every component the Settings values (14 components; header strip, footer, contact, property page, agent card, Home, become-an-agent, page titles, Contact search description); all WhatsApp buttons use the Settings number; footer social icons only for networks with an address; Laravel embeds the details on every page and fills in the "needs JavaScript" message; hard-coded address on Home fixed.
- Tests: 249 Laravel tests passing (1 new, covering 8 page types); lint 0 warnings; release build; browser check with changed phone, WhatsApp, address and a Facebook link (all pages and WhatsApp links follow; only the Facebook icon shows), then restored (original details, no icons).
- Docs: BUILD_PLAN, PROGRESS (next: B14), MASTER_CHECKLIST, KNOWN_ISSUES (K-026 fixed, new K-029), backend README.

## 2026-11-26 (F26a content pages from the database — merged)
- B13c merged into main (PR #41).
- Approved DEC-114 (F26 split into F26a/F26b; Insights launch with what the team publishes; F26a approach as defaults, confirmed on merge).
- Built F26a on branch `section/e-f26a-content-from-backend`: Insights list and articles (photo or branded cover, read time, related, "Articles coming soon"), Home "Latest insights" (hidden when none), FAQ (groups, notes, answers with lists), Privacy/Terms/Cookies (review notice follows its switch; "Last updated" otherwise), About team (photos from uploads), all from the API; Laravel embeds each page's content (`window.__MGR_DATA__`) so pages show at once without extra requests; unpublished article addresses are 404; sample-article notes removed; code copies (`articles.js`, `faqs.js`, `legal.js`, `TEAM`) deleted; pre-rendered pages now 7.
- Tests: 248 Laravel tests passing (4 new); lint 0 warnings; release build; browser check (coming-soon state, publishing two drafts, article page, Home cards, FAQ, legal notice on and off, team, no extra API calls on load, 404 for a draft, phone).
- Docs: BUILD_PLAN (F26a/F26b, B14 note), PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-026, new K-028), backend README.

## 2026-11-26 (B13c site settings — merged)
- B13b merged into main (PR #40).
- Approved DEC-113 (only social icons with a link are shown; closes PROGRESS question 7).
- Built B13c on branch `section/e-b13c-site-settings`: Super admin > Settings (company details with checks, social page addresses, activity log with old and new values), emails follow the settings with built-in fallback, public-details API for F26, Clear cache button (DEPLOYMENT.md §3). No database change.
- Tests: 245 Laravel tests passing (6 new); browser check (settings form, validation messages, saved phone and Facebook link in the API, the new phone in a real enquiry email, Clear cache, Admin forbidden, phone).
- Docs: BUILD_PLAN, BACKEND_CHECKLIST §13, DEPLOYMENT (§2.6 step 3, §3 step 7), PROGRESS (next: F26; question 7 closed), MASTER_CHECKLIST, KNOWN_ISSUES (K-026), backend README.

## 2026-11-26 (B13b FAQ, legal pages and team — merged)
- B13a merged into main (PR #39).
- Approved DEC-112 (legal pages Super admin only; per-page review notice switch).
- Built B13b on branch `section/e-b13b-faq-legal-team`: Admin > FAQ (groups with notes, questions, order, hide), Admin > Team (bio, photo, order, hide; Super admin delete), Super admin > Legal pages (sections, automatic "last updated", review notice switch); API for F26; `content:import-current` with SQL and photo export. Legal text moved unchanged from `Pages.jsx` to `src/data/legal.js` (pre-rendered Privacy and Terms pages byte-identical). Database: `faq_groups`, `faqs`, `pages.show_draft_notice` (migration, regenerated `schema.sql`/`seed.sql` (34 tables), `upgrade-b13b-content.sql`, tested against a B13a-era install).
- Tests: 239 Laravel tests passing (4 new); imported FAQ, legal pages and team checked identical to the website text; browser check (FAQ, question form, legal list and edit with a new section and the notice switched off, team and Super admin delete, Admin forbidden from legal pages, phone).
- Docs: BUILD_PLAN, BACKEND_CHECKLIST §13, DATABASE_SCHEMA, sql README, DEPLOYMENT (release contents, §2.5, §3, table count), PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-026 widened, new K-027), backend README.

## 2026-11-26 (B13a Insights management — merged)
- F24 merged into main (PR #38). Phase D complete.
- Approved DEC-110 (B13 split into B13a–c; Home/About/Services text stays in code; simple editor; Admins manage Insights) and DEC-111 (B13a details; import the 6 current articles as drafts).
- Built B13a on branch `section/e-b13a-insights`: Admin > Insights (list with status tabs and search; form with category, tags, summary, simple editor, optional cover photo, search fields; preview; publish now, schedule, archive, back to draft; permanent delete for the Super admin); Insights categories in Admin > Lists; published-only API for F26; `insights:import-drafts` with an SQL export. Database: `blog_categories.is_active` (migration, regenerated `schema.sql`/`seed.sql` with the 7 categories, `upgrade-b13a-insights.sql`, tested against an F24-era install).
- Tests: 235 Laravel tests passing (10 new); the 6 articles round-trip exactly through the editor format; browser check (6 drafts listed, write, cover, preview, schedule, publish, API, archive, Lists, Super admin delete, phone).
- Docs: BUILD_PLAN (B13a–c), BACKEND_CHECKLIST §13, DATABASE_SCHEMA, sql README, DEPLOYMENT (release contents, §2.5, §3), PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-026), backend README.

## 2026-11-26 (F24 newsletter — merged)
- F23 merged into main (PR #37).
- Approved DEC-109 (double opt-in, required consent tick box, Super admin only list).
- Built F24 on branch `section/d-f24-newsletter`: newsletter API (sign up, signed confirmation link, unsubscribe), confirmation email with unsubscribe link, Super admin > Newsletter (counts, list, CSV of confirmed subscribers with unsubscribe links); home and footer forms with the consent tick box; `/newsletter/confirmed` and `/newsletter/unsubscribe` pages; Privacy Policy newsletter wording (for the lawyer's review, K-018). Database: `confirmed_at` by migration, regenerated `schema.sql`/`seed.sql`, and `upgrade-f24-newsletter.sql` (tested: a B2-installed database ends identical to a fresh install).
- Tests: 225 Laravel tests passing (10 new); lint 0 warnings; release build (18 pages); browser check (home and footer sign-up, missing consent, confirm from the emailed link, invalid link, unsubscribe and bad link, Super admin page and CSV, Admin forbidden, phone).
- Docs: BUILD_PLAN, DATABASE_SCHEMA, sql README, DEPLOYMENT §3, PROGRESS (next: Phase E; question 17), MASTER_CHECKLIST, KNOWN_ISSUES (K-025), backend README.

## 2026-11-26 (F23 enquiry forms — merged)
- B9 merged into main (PR #36).
- Approved DEC-108 (support@ choice added; failure screen with Try again and WhatsApp).
- Built F23 on branch `section/d-f23-enquiry-forms`: the enquiry form (property, contact and services pages) posts to `/api/enquiries` with the listing reference or the visitor's choice and the page it came from; backend messages shown next to fields; "Thank you" screen (mentions the confirmation email); "too many" and "couldn't send" screens with Try again and Send on WhatsApp instead (pre-filled); 8th choice for support@. WhatsApp click-to-chat unchanged. Fixes K-020, closes T-005.
- Tests: lint 0 warnings; 215 Laravel tests passing; release build; browser check against the local site (each form → right mailbox, source and agent, emails in the log; listing withdrawn after loading; server unreachable then Try again; 6th enquiry in 10 minutes; phone view).
- Docs: BUILD_PLAN, BRAND_AND_CONTACTS §5.1, PROGRESS (next: F24), MASTER_CHECKLIST, KNOWN_ISSUES (K-020), TASK_TRACKER (T-005).

## 2026-11-26 (B9 multilingual groundwork — merged)
- B12 merged into main (PR #35).
- Approved DEC-107 (English keeps today's addresses; Google Translate built but off; React interface text later).
- Built B9 on branch `section/d-b9-multilingual`: language list from `.env`; API `?lang=` with English fallback and `GET /api/languages`; Google Cloud Translation service (no package; key in a header, never in errors); machine translation of listing text after saving, hourly `translations:fill` for retries and new languages (also from the dashboard without cron); `/sw/...` page addresses when a language is switched on. Nothing visible changes while English only.
- Tests: 215 Laravel tests passing (7 new); release build and local site checked unchanged (same pages, no switcher, `/sw/...` is 404).
- Docs: BUILD_PLAN, BACKEND_CHECKLIST §9, PROGRESS (next: F23), MASTER_CHECKLIST, KNOWN_ISSUES (K-024), DEPLOYMENT §7 "Adding a language", `.env.example`, backend README.

## 2026-11-26 (B12 scheduled jobs — merged)
- B11 merged into main (PR #34).
- Approved DEC-106 (dashboard clean-up fallback; failed emails listed with "Try again").
- Built B12 on branch `section/d-b12-scheduled-jobs`: schedule (heartbeat, rate 09:00 + retry 12:00 only after a failure, `applications:clean` daily, weekly tidy-up, queue worker last); cron detection (`CronStatus`); queued emails with 3 tries; fallbacks without cron (`Maintenance`: emails after the page, daily clean-up from the dashboard); password reset and verification through the safe sender; Super admin > Email shows cron status, waiting emails and failed emails with "Try again" (reasons without the password or file paths). Fixes K-005 and K-021; closes T-009.
- Tests: 208 Laravel tests passing (12 new); local MariaDB check with cron off, cron on, a broken mail server (3 tries, then failed list, Try again after the fix) and the dashboard clean-up.
- Docs: BUILD_PLAN, BACKEND_CHECKLIST §11–12, PROGRESS (next: B9), MASTER_CHECKLIST, KNOWN_ISSUES (K-005, K-021, new K-023), TASK_TRACKER (T-009), DEPLOYMENT §2.8, backend README.

## 2026-11-26 (B11 emails — merged)
- B10 merged into main (PR #33).
- Approved DEC-105 (English only for now, send straight away, visitor confirmation, test-email button).
- Built B11 on branch `section/d-b11-emails`: branded email layout (PNG logo for email programs, brand colours, company footer); new emails for leads (routed mailbox with Reply-To the visitor), agent copies (no visitor contact details; also on reassign), visitor confirmation, admin@ alerts (agent applications, listings submitted or changed after publishing), listing approved / sent back to the agent; `Mailer::send` logs failures without losing data; Super admin > Email page with test email. Fixes K-011.
- Tests: 196 Laravel tests passing (12 new); every email rendered and checked on computer and phone; end-to-end enquiry through the local site (emails written to the log).
- Docs: BUILD_PLAN, BACKEND_CHECKLIST §11, PROGRESS (next: B12), MASTER_CHECKLIST, KNOWN_ISSUES (K-005, K-011, K-020, new K-021, K-022), TASK_TRACKER (T-010), DEPLOYMENT (§2.6 email check, `MAIL_SCHEME` fix, §2.9), backend README.

## 2026-11-26 (B10 enquiries and leads — merged)
- F22 merged into main (PR #32). Phase C complete.
- Approved DEC-104 (spam-trap field and rate limit; agents don't see the visitor's phone or email).
- Built B10 on branch `section/d-b10-enquiries`: `POST /api/enquiries` (validation, consent, spam trap, 5 per 10 minutes, mailbox route by choice or listing, agent linked from the listing); `Enquiry` and `EnquiryNote` models; `EnquiryPolicy`; admin **Enquiries** (filters by status, mailbox, agent, search; detail with contact details, status, notes, reassign; CSV export with formula escaping) and agent **My leads** (own and assigned leads, status and notes, no contact details). Activity log for every change. No database change.
- Tests: 184 Laravel tests passing (19 new); browser check of the admin and agent pages on computer and phone. WhatsApp links checked: already use the company number with the reference.
- Docs: BUILD_PLAN, BACKEND_CHECKLIST §10, PROGRESS (next: B11), MASTER_CHECKLIST, KNOWN_ISSUES (K-020), DEPLOYMENT check, backend README.

## 2026-11-26 (F22 agent details — merged)
- F21 merged into main (PR #31).
- Approved DEC-103 ("Listed by Masaki Green Realty" for company listings).
- Built F22 on branch `section/c-f22-agent-details`: `AgentCard` in the property page's side column ("Your agent" with only the allowed details, phone/email links when switched on; "Listed by Masaki Green Realty" with logo and address for company listings); brochure "Agent" / "Listed by" line (`src/lib/agent.js`). No backend changes.
- Tests: 165 Laravel tests passing; lint 0 warnings; browser check with the default settings, phone and email on, name/photo/bio hidden, a company listing, a suspended agent (listing not found) and phone view.
- Docs: BUILD_PLAN, PROGRESS (next: Phase D), MASTER_CHECKLIST.

## 2026-11-26 (F21 become an agent — merged)
- F20 merged into main (PR #30).
- Approved DEC-102 (footer link; agree to the site's Terms and Privacy Policy).
- Built F21 on branch `section/c-f21-become-agent`: `src/pages/BecomeAgent.jsx` — "how it works", application form (basic details, photo preview with type/size checks, terms agreement), thank-you; private update page from the "more info" email (admin note, filled-in form, used/expired link message, noindex); `apiSendForm` for forms with files; footer link; Privacy Policy line on deleting unsuccessful applications after one month; page pre-rendered (17 pages). Backend: the two addresses served (K-008 fixed).
- Tests: 165 passing (2 new addresses). Browser run: empty-form messages, apply with photo, duplicate refused, admin sees the photo and asks for more information, the emailed link opens the update page, update sent, back to Submitted, used link refused, Privacy line, phone.
- Docs: BUILD_PLAN, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-008 fixed, K-018), TASK_TRACKER (T-009).

## 2026-11-26 (F20 client accounts — merged)
- F19 merged into main (PR #29); DEC-100 and the wording confirmed.
- Approved DEC-101 (account pages, header sign-in icon).
- Built F20 on branch `section/c-f20-client-accounts`: `src/pages/Account.jsx` (register with privacy consent and "check your email" + resend, sign in with unconfirmed/lockout messages, forgot and reset password, account page with details, email change, password change, sign out, "email confirmed"); `AuthProvider` / `useAuth`; `apiSend` with the Sanctum security cookie (retry on expiry); header person icon and phone-menu link; noindex on account pages. Backend: `GET /api/auth/session`; account addresses in `SpaController::PAGES` (K-006 fixed); **rate limits now each have their own counter** (they shared one per visitor; K-019).
- Tests: 163 passing (3 new: session, account addresses, separate rate-limit counters). Full browser run on the local server with emails read from the local mail log: register, resend, confirm, wrong password, sign in, edit, change password, stay signed in after reload, sign out, forgot, reset, sign in with the new password, agent refused, lockout, phone menu.
- Docs: README, backend README, BUILD_PLAN, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-006 fixed, K-019).

## 2026-11-26 (F19 both prices — merged)
- F18 merged into main (PR #28); DEC-099 confirmed.
- DEC-100 (owner said "go" without choosing; full amounts on cards applied and flagged).
- Built F19 on branch `section/c-f19-both-prices`: `approxPrice` and `rateNote` helpers; cards show "≈ <other currency> <amount> (approx.)"; the property page price box, specifications, brochure and Compare show the other currency with the rate, source and date; "Converted price on request" without a rate. Wording: filter hint, price-sort note, Compare intro and currency note, home "Clear, honest pricing", Terms "Prices" clause, FAQ comparison answer and new "Which currency do I pay in?", currency article shown again with updated text. 16 pages pre-rendered (the article is back).
- Tests: Laravel suite unchanged and passing; lint 0 warnings; browser check of every price place, "Price on request", the no-rate case, FAQ, Terms, article, phone.
- Docs: BUILD_PLAN, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-018).

## 2026-11-26 (F18 price display — merged)
- F17 merged into main (PR #27).
- DEC-099 (owner said "go" without choosing; recommended options applied and flagged): no tag for Fixed on cards; "Price terms" row; admin-managed price display list.
- Built F18 on branch `section/c-f18-price-display`: `priceTag` / `priceTerms` helpers; cards and the property price box show the option's label as a tag (Negotiable, Slightly negotiable, or any new option); "Price terms" row on the property page, brochure and Compare (replaces "Negotiable: Yes/No"); admin Lists > Price display (rename, switch off, add with "show the price"; codes fixed; last active option protected).
- Tests: 156 passing (3 new). Browser check with each of the 5 options on the local listings (cards, property page, Compare, admin list, phone). Lint 0 warnings.
- Docs: backend README, BUILD_PLAN, PROGRESS, MASTER_CHECKLIST.

## 2026-11-26 (F17 listings from the database — merged)
- B8 merged into main (PR #26); DEC-097 recorded before merging (always show both TZS and USD).
- Approved DEC-098 (F17 covers listings only; new item F26 for articles, FAQ and pages after B13).
- Built F17 on branch `section/c-f17-listings-api`: `src/lib/api.js`, `useApi`, `toListing` (API → the site's listing shape, so the look stays); home featured listings, category counts and search regions; Properties page search, filters, sorting and pages on the server, filter choices from the database; property page with photos, artist's-impression note, similar listings, sold banner and "not found"; Compare, Saved and recently viewed; loading cards and a "Try again" message; server photos in `PropertyImage` (800/1600 srcset). Preview banner and sample listings gone; hero caption link updated to the new address. Property pages no longer pre-rendered (B14). Dev proxy for `/api` and `/uploads`. Backend: `GET /api/properties/by-refs`.
- Tests: 153 Laravel tests passing (1 new); lint 0 warnings; release build pre-renders 15 pages. Browser check on the local MariaDB with the 8 real listings (all pages, filters, sorts, pages, gallery, save/compare across reloads, recently viewed, sold, not found, error and retry, phone).
- Docs: README, backend README, BUILD_PLAN (F17, F26), BACKEND_CHECKLIST §8 done, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-003, K-017).

## 2026-11-26 (B8 currency — merged)
- B7 merged into main (PR #25).
- The lawyer gave the go-ahead on USD prices (DEC-095, closes DEC-075; K-004 resolved), on condition that both TZS and USD are always shown (DEC-097). Approved DEC-096 (exchange rate details).
- Built B8 on branch `section/c-b8-currency`: Bank of Tanzania rate reader (USD average from the Exchange Rates page; misreads refused, last good rate kept); `rates:fetch` command; Super admin Exchange rate page (rate in use, history, Update now, manual entry, activity log); approximate price in the other currency in the listings API (`price.approx`) and `GET /api/exchange-rate`. `BOT_RATES_URL` in `.env.example`. No database changes.
- Tests: 152 passing (9 new, with a copy of the bank's table layout). Real fetch not possible from the development workspace (K-016); the error path and manual entry checked in the browser.
- Docs: backend README, DEPLOYMENT.md (§2.8, checklist), BACKEND_CHECKLIST §7 done / §8 in review, BUILD_PLAN (legal resolved, F19 follow-ups), PROGRESS, MASTER_CHECKLIST, TASK_TRACKER (T-003), PROJECT_SCOPE, KNOWN_ISSUES (K-004 resolved, K-015, K-016).

## 2026-11-26 (B7 search API — merged)
- B6 merged into main (PR #24).
- Built B7 on branch `section/c-b7-search-api`: public read-only API — search with the React page's filter names (price only within a currency, DEC-009), sorting as the current site (each currency together, "on request" last), pagination with exact counts; one listing with photos, videos, amenities, allowed agent details and 3 similar; comparison of up to 4 listings; filter options with counts; rate limit. Agent public details moved into `AgentProfile::publicData()` (same output). No database changes, no decisions needed.
- Tests: 143 passing (10 new). Spot checks on the local MariaDB with the 8 real listings.
- Docs: backend README (API reference), BACKEND_CHECKLIST §6 done / §7 in review, BUILD_PLAN, PROGRESS, MASTER_CHECKLIST.

## 2026-11-26 (B6 photos and videos — merged)
- B5 merged into main (PR #23).
- Approved DEC-093 (photos 30 × 15 MB; videos 3 × 100 MB) and DEC-094 (agent media changes on a live listing need approval). DEC-091 marked done.
- Built B6 on branch `section/c-b6-media`: `ImageProcessor` (GD → WebP 800 + 1600, never enlarged, EXIF orientation, 40 MP cap); photo upload, cover, order, caption, ALT and delete; video upload and delete; same actions for agents (own, not archived) and admins; files removed with the photo or video; disk usage on the Super admin dashboard; agent photos as WebP 400 + 800; `listings:import-real` imports MGR-0001 to MGR-0008 with 61 photos as published company listings and exports `real-listings.sql` + photos for the first installation. Addresses no longer repeat the area when the title already has it, and keep decimals readable ("6-4-acre"). No database changes.
- Tests: 133 passing (10 new). Generated SQL tested on a fresh database built from schema.sql + seed.sql (8 listings, 61 photos, lookups resolved; a second import stops safely). Browser check of the imported photos, upload, cover, order, caption, video and delete, phone view.
- Docs: DEPLOYMENT.md (release step 5, install step 2.5.4, PHP settings, checklist), backend README, BACKEND_CHECKLIST §5 done / §6 in review, BUILD_PLAN, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-009 fixed, K-013, K-014).

## 2026-11-26 (B5 properties and approval — merged)
- B4 merged into main (PR #22); DEC-088 recorded before merging.
- Approved DEC-089 (address = title + area + reference), DEC-090 (live edits), DEC-091 (8 real listings imported in B6; new references from MGR-0009) and DEC-092 (category rules, admins publish drafts directly, Super admin deletes).
- Built B5 on branch `section/c-b5-properties`: models Property, PropertyTranslation, Category, Amenity, Location, PriceDisplayOption; listing form with category-aware rules (also hides fields in the browser); agent pages (own listings, save draft, send for approval, availability at once on live listings, other live edits back to review, archived read-only, admin comments shown); admin pages (status tabs, search, add for company or agent, edit, approve/publish, send back with comment, archive, publish again, featured, SEO, Super admin delete); admin lists for categories, amenities and locations (add, edit, switch off); `Property::public()` hides suspended agents' listings; activity log for every step. No database changes.
- Tests: 123 passing (21 new). Browser check of the full agent → admin → agent flow, Land fields hidden, lists, phone form.
- Docs: backend README (listings), DATABASE_SCHEMA (DEC-089), BACKEND_CHECKLIST §4 done / §5 in review, BUILD_PLAN (B6 note), PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-011, K-012).

## 2026-11-26 (B4 agents — merged)
- F16 merged into main (PR #21). Phase B complete.
- Approved DEC-086 (agent website details set per agent; name, photo, bio shown by default), DEC-087 (private update link for "More info needed") and DEC-088 (rejected applications deleted after 1 month; job in B12, T-009). DEC-019 note updated.
- Built B4 on branch `section/c-b4-agents`: models AgentApplication, AgentProfile, AgentDisplaySetting; API to apply (validation, photo rules, duplicate check, 5 per hour), private update link (signed, one use, 14 days) and public profile (allowed details only, active agents only); admin pages for the application queue (status tabs), application review (under review, approve, reject with reason, ask for more info) and agents (website details, suspend, reactivate); applicant email at each change; activity log for every action. Approval creates the agent account, profile and display settings and emails a set-password link. No database changes.
- Tests: 102 passing (adds 8 applicant and 15 admin/profile tests, including set-password → agent sign-in and suspension). Browser check of the admin flow on a local MariaDB.
- Docs: backend README (agents), DATABASE_SCHEMA (DEC-086), BACKEND_CHECKLIST §4, BUILD_PLAN (F21, F22 notes), PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-008 to K-010).

## 2026-11-26 (F16 pre-rendering — merged)
- F15 merged into main (PR #20).
- Approved DEC-085 (pre-rendering with React's own server rendering; no new packages).
- Built F16 on branch `section/b-f16-prerendering`: `src/entry-server.jsx` lists and renders every public page (10 pages, 14 properties, 5 articles = 29) with its title, description and canonical; `npm run build:release` now also builds it (`vite build --ssr`) and writes finished pages to `backend/resources/spa/pages/`, checking each has a heading and title. `SpaController` sends the finished page (shell when the address has a query or no finished page exists). `src/main.jsx` takes over finished pages (`hydrateRoot`). Saved/compare/recent lists and the closed preview bar are read from the device right after load (`useHydrated`), so the first draw matches; share links use the page's real address.
- Tests: 79 passing (adds finished page served, filtered addresses get the shell, fallback to shell, unknown addresses never use a finished page). Browser check with JavaScript off (content, titles, links present) and on (no console errors on 13 pages incl. a filtered one; saved, compare, recently viewed kept across reloads; gallery; filters; preview bar; form validation; share link; menus; phone).
- Docs: DEPLOYMENT.md build step 2, README, backend README, BUILD_PLAN, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-003 narrowed to B14).

## 2026-11-26 (F15 real page addresses — merged)
- B3 merged into main (PR #19).
- Approved DEC-084 (Laravel serves the React site; canonical per page; old `#/` links not redirected).
- Built F15 on branch `section/b-f15-real-addresses`: React uses normal addresses (BrowserRouter, assets from `/`); Services jump links updated; each page sets its canonical address. Laravel `SpaController` fallback serves the page shell (200 for known pages, 404 otherwise; never cached; 503 if not built); `/admin`, `/agent`, `/api`, `/up` unaffected. Caching and security rules moved from the old frontend `.htaccess` into Laravel's (`assets/` cached a year, icons a week). New `npm run build:release` (scripts/build-release.mjs, no new packages); copied build files git-ignored. Laravel's robots.txt now matches the site's.
- Tests: 75 passing (adds every page address, 404s, non-React areas, no-cache, missing build). Browser check: direct links, refresh, menu clicks, Back button, Services jump links, 404 page, phone.
- Docs: DEPLOYMENT.md build step 2, CPANEL_DEPLOYMENT.md marked superseded, README, backend README, BUILD_PLAN, BACKEND_CHECKLIST §3 done, PROGRESS, MASTER_CHECKLIST, KNOWN_ISSUES (K-003 updated, K-006, K-007).

## 2026-11-26 (B3 sign-in and permissions — merged)
- B2 merged into main (PR #18); DEC-082 confirmed.
- Approved DEC-083 (admins at /admin/login, agents at /agent/login; Laravel Sanctum approved; client API).
- Built B3 on branch `section/b-b3-auth-roles`: Laravel Sanctum 4.5 (no new tables: cookie sessions, not tokens). Role helpers on User; abilities defined once (Super admin only; Admin; own listings; own profile), suspended accounts have none; `role:` middleware. Staff sign-in pages (branded, noindex) with logout, forgot/reset password, 5-attempt lockout, session renewal, last sign-in time and activity log; placeholder dashboards. Client JSON API under /api/auth (register with privacy consent, verify email, sign in/out, me, profile, password, forgot/reset) with reset links pointing to the React page. Password minimum 10 characters.
- Tests: 57 passing (adds staff sign-in, client API and the full role × ability table). Browser check of the sign-in pages on a local MariaDB.
- Docs: backend README (sign-in and permissions, local settings), `.env.example` (SANCTUM_STATEFUL_DOMAINS), DEPLOYMENT.md §2.6 and §2.9, BACKEND_CHECKLIST §2 done / §3 in review / §17 Sanctum, BUILD_PLAN, PROGRESS, MASTER_CHECKLIST, TASK_TRACKER, KNOWN_ISSUES (K-005).

## 2026-11-26 (B2 database — merged)
- B1 merged into main (PR #17).
- DEC-082 recorded as a default to confirm at merge (Super admin seeded with no password as admin@; 11 search areas).
- Built B2 on branch `section/b-b2-database` (DEC-022): 6 new migrations plus the adjusted users migration (role, status, phone, last login, nullable password; sessions and cache tables removed per DEC-081) — 32 tables, 283 columns, foreign keys and indexes. Seeders for categories (9), amenities (16), locations (11), price display options (5), settings (11), first Super admin; safe to run twice. User model: role never mass-assigned.
- `backend/database/sql/build-sql.sh` builds `schema.sql` (no DROP TABLE lines) and `seed.sql` (no passwords) from a throw-away MariaDB 10.11 database; both committed and tested by importing into a fresh MariaDB 10.11 database. `backend/database/sql/README.md` explains rebuilding and writing `upgrade-<version>.sql`.
- docs/DATABASE_SCHEMA.md written (generated from MariaDB and annotated). DEPLOYMENT.md §1, §2.5 (import paths, checks, no-drop protection) and §2.9 (setting the Super admin password) updated.
- Tests: 14 passing (adds tables, key columns, seeders, Super admin without password, role mass-assignment, SQL files up to date and safe).

## 2026-11-26 (B1 Laravel setup — merged)
- F14 merged into main (PR #16). **Phase A complete.**
- Approved DEC-081 (Laravel 13 in `backend/` of this repo, Composer targets PHP 8.3, public path from `index.php`, uploads disk, file sessions/cache until B2).
- Built B1 on branch `section/b-b1-laravel-setup`: Laravel 13.44 app; starter extras removed (welcome page, Vite/npm files, and the starter's own AGENTS.md/CLAUDE.md, since the repo-root AGENTS.md is the only rulebook). `.env.example` rewritten with production defaults and no secrets (MariaDB, SMTP via info@, database queue, daily logs, Africa/Dar_es_Salaam, uploads path). `public/index.php` sets the public folder to its own directory; new `uploads` disk writes to `UPLOADS_PATH` (public_html/uploads). Health check at /up kept. Tests: 7 passing (health, no welcome page, errors hidden and logged, uploads disk, .env.example safety, index.php public path).
- Docs: backend/README.md, plan/docs/DATABASE_SCHEMA.md (placeholder), TASK_TRACKER.md and KNOWN_ISSUES.md started; DEPLOYMENT.md §1, §2.2, §2.4, §2.6 updated to match the code; HOSTING.md, BACKEND_CHECKLIST §1, BUILD_PLAN, PROGRESS, MASTER_CHECKLIST, AGENTS.md §0, READMEs.
- Blocker cleared: Packagist was not reachable from Claude's workspace; Kennedy allowed it in Claude's network settings.

## 2026-11-26 (F14 enquiry type — merged)
- F13 merged into main (PR #15).
- Approved DEC-080 (keep the 7 enquiry choices and map them to mailboxes).
- Built F14 on branch `section/a-f14-enquiry-type` (DEC-049): form label "What is this about?" on the contact and service forms; `ENQUIRY_ROUTES` (choice → route key) and `PROPERTY_ROUTES` (sale/rent) added to `src/data/company.js` for the backend (B10, F23). Mailbox addresses are not in the frontend; routing table added to BRAND_AND_CONTACTS §5.1. Checked that only info@ is shown on the site (legal@ on the Privacy Policy only). support@ choice left as an open question.
- Screenshot in plan/docs/build-evidence/f14/.

## 2026-11-26 (F13 newsletter — merged)
- F12 merged into main (PR #14).
- Built F13 on branch `section/a-f13-newsletter` (DEC-052): newsletter sign-up section added to the home page (between Insights and Contact), using the footer's existing wording and the same form. Both forms still say sign-up is "coming soon" until the backend stores subscribers (F24). Added a short privacy line with a Privacy Policy link under both forms, and readable message colours on light backgrounds. No new decisions.
- Screenshots in plan/docs/build-evidence/f13/.

## 2026-11-26 (F12 code warnings — merged)
- F11 merged into main (PR #13).
- Built F12 on branch `section/a-f12-lint-warnings` (DEC-054): lint 5 warnings → 0. Removed the unused `hasPhoto` export; moved `usePageTitle` to `src/lib/usePageTitle.js` and `useStore` (with the store context) to `src/lib/useStore.js`, updating imports; footer year worked out once at load; mobile menu now remembers the page it was opened on and closes itself on page change (no setState in an effect). No visible changes. No new decisions.

## 2026-11-26 (F11 Insights — merged)
- F10 merged into main (PR #12).
- Approved DEC-079 (branded article covers; currency sample article hidden until the lawyer answers).
- Built F11 on branch `section/a-f11-insights` (DEC-058): new ArticleCover component (navy or green by category, category icon and name) on the Insights list, lead card, article pages and the home page Insights cards, replacing the drawn illustrations and their "Illustration" tag. Category buttons in one row that scrolls sideways (fade at the edge), search on the same line on desktop and above the row on phones. Article share buttons use the real Facebook and X icons. The article "Need help with…?" button uses a category-to-service map that can point to any of the 8 services (articles may override). Sample article "Understanding property prices listed in TZS and USD" hidden everywhere (lists, related, home, direct link); its category chip disappears as it has no other articles. Articles stay labelled as samples; no new articles written.
- Before/after screenshots in plan/docs/build-evidence/f11/.

## 2026-11-26 (F10 photos — merged)
- F9 merged into main (PR #11).
- Approved DEC-078: one-time WebP conversion with scripts/photos_to_webp.py, no new package.
- Built F10 on branch `section/a-f10-photos` (DEC-054): 61 listing photos converted to WebP at 800 px (all) and 1600 px (54 large enough), never enlarged. PropertyImage now uses srcset + sizes (default: full width on phones, half the screen on larger screens; main gallery 66vw; thumbnails 160px; full-screen view 100vw). Originals moved to plan/assets/photos-original/ and no longer shipped. Phone set totals 3.1 MB and desktop set 4.8 MB, against 8.4 MB of JPGs before; visitors download one size per photo. README and CPANEL_DEPLOYMENT photo instructions updated.
- Screenshots and a 100% quality comparison in plan/docs/build-evidence/f10/.

## 2026-11-26 (F9 price wording — merged)
- F8 merged into main (PR #10).
- Built F9 on branch `section/a-f9-price-wording` (DEC-050): removed all "never converted" / "not converted" wording. Properties filter hint and price-sort note now say "Prices are shown as listed"; the compare warning says mixed TZS/USD amounts "can't be compared directly"; the "We do not convert prices" section removed from the sample article; code comments in format.js and properties.js and the README rule updated. No converted price added (F19, pending DEC-075). No new decisions.
- Screenshots in plan/docs/build-evidence/f9/.

## 2026-11-26 (F8 legal pages — merged)
- F7 merged into main (PR #9).
- Approved DEC-076 (legal name Masaki Green Realty Limited on legal pages) and DEC-077 (data requests to legal@, shown on the Privacy Policy only; adds to DEC-036). Updated BRAND_AND_CONTACTS.
- Built F8 on branch `section/a-f8-legal-pages` (DEC-055): Privacy Policy rewritten for the Personal Data Protection Act 2022 (controller, data collected today, purposes and basis, sharing incl. approved agents, transfers abroad, retention, security, rights, complaints to the PDPC, browser storage). Terms rewritten (operator, approved agents and listing approval, property information, prices as listed with no "not converted" wording per DEC-075, images, enquiries, use, IP, liability, Tanzanian law). Cookies page updated (no analytics; consent before any analytics). Each page shows "Draft, last updated" and a lawyer-review note. PDPC registration and server location marked PENDING CONFIRMATION. `COMPANY.legalName` and `COMPANY.legalEmail` added.
- Added data protection items to the "Waiting on Alex" list (item 11) and section 8 of the master checklist.
- Screenshots in plan/docs/build-evidence/f8/.

## 2026-11-26 (F7 FAQ rewrite — merged)
- F6 merged into main (PR #8).
- Found during research: Tanzania's Foreign Currency Usage Regulations (GN 198 of 2025) require prices in TZS. Approved DEC-075 (interim: keep TZS or USD per listing until a lawyer advises). Risk added to PROJECT_SCOPE §3, blocker added to PROGRESS and BUILD_PLAN, item 10 added to the "Waiting on Alex" list.
- Built F7 on branch `section/a-f7-faq` (DEC-048, DEC-061): FAQ rewritten in six groups (Working with us; Buying in Tanzania; Renting; International buyers and tenants; Property owners and agents; Using this website), 27 questions. Covers right of occupancy, official search, lawyers, taxes (no figures), leases, foreigners and the Land Act s.20 / TIC derivative right, inheritance, diaspora proposals (not law), residence permit classes, viewing from abroad, approved agents and listing approval. Legal groups show a "general information, not legal advice" note. "Never converted" wording removed from the FAQ. Payment currency not answered (DEC-075). FAQ intro and meta description updated.
- Screenshots in plan/docs/build-evidence/f7/.

## 2026-11-26 (F6 team section — merged)
- F5 merged into main (PR #7).
- Approved DEC-073 (fix three typos in Mr. Mseba's bio) and DEC-074 (About keeps its current mission, vision and values).
- Built F6 on branch `section/a-f6-team`: "Our team" section on the About page, after Core values, with Ms. Joy Samuel Massawe (Real Estate Practitioner) and Mr. Shabani Mseba Hassani (no title). Bios from docs/TEAM.md; Ms. Massawe's word for word, Mr. Mseba's with only the three typo fixes. Round photos (WebP 400/800 px from plan/assets/team/web/, lazy loaded). `TEAM` added to `src/data/company.js`. Updated docs/TEAM.md.
- Screenshots in plan/docs/build-evidence/f6/.

## 2026-11-26 (F5 services page — merged)
- F4 merged into main (PR #5).
- Approved DEC-072: Mortgage & Financing is not offered; removed from the Services page, footer and plan. DEC-056 marked Partly superseded.
- Built F5 on branch `section/a-f5-services`: Services page in two groups with a jump-link row at the top. Core services (Sales, Rentals, Management, Investment & Advisory) keep their text and layout. New "Advisory & opportunities" cards: Property Consultation, Legal Inputs, Joint Ventures & Partnerships, Sales & Marketing Opportunities, with text reworded from plan/source/Masaki_Green_Realty_profile_Final.pdf only (the profile's "best team" claim left out). Each card has Send an enquiry (pre-fills the service form) and WhatsApp.
- Footer names now match the profile; all 8 footer service links jump to their own section. `MORE_SERVICES` added to `src/data/company.js`; `EnquiryForm` accepts a default message.
- Screenshots in plan/docs/build-evidence/f5/.

## 2026-11-26 (final company profile added)
- Approved DEC-071: added the final company profile PDF at plan/source/Masaki_Green_Realty_profile_Final.pdf (source for About, Team and Services, DEC-024). Referenced from plan/README.md. No other PDFs added.

## 2026-11-26 (F4 modern hero — in review)
- F3 merged into main (PR #4).
- Approved DEC-070: keep the hero image, modernise the layout.
- Built F4 on branch `section/a-f4-modern-hero`: hero height up to 720 px (78% of the screen), lighter shading that shows more of the building, tighter headline, quick links (For Sale, For Rent, Land, Commercial) to existing filters, tab-style All/Buy/Rent in the search box, single-column search on phones, stronger shading on tablets for readability. Text, buttons, search fields and the artist's-impression caption unchanged.
- Hero image: WebP copies `src/assets/hero/amber-coast-hero-800.webp` (85 KB) and `-1600.webp` (218 KB) replace the 371 KB JPG in the hero, loaded first (`fetchpriority=high`). The JPG stays in the listing gallery.
- Before/after screenshots in plan/docs/build-evidence/f4/.

## 2026-11-26 (F3 remove Google Maps links — merged)
- F2 merged into main (PR #3).
- Approved DEC-069: map-like pictures removed along with the map links.
- Built F3 on branch `section/a-f3-remove-map-links` (DEC-053, DEC-032, DEC-069): removed the "View area on Google Maps" link and the map-like picture on property pages, replaced by an address card (area as text, exact address shared on enquiry). Removed the "Open in Google Maps" link and map-like picture on the contact page; the Office address card stays. Terms page no longer mentions map services. Removed the unused map CSS.
- Screenshots in plan/docs/build-evidence/f3/.

## 2026-11-26 (F2 footer — merged)
- F1 merged into main (PR #2).
- Built F2 on branch `section/a-f2-footer` (DEC-057): removed the Properties column; one Company column with About Us, all 9 services, Insights, FAQ and Contact (Contact newly added); social media icons (Facebook, Instagram, X, LinkedIn) under the brand text, not linked and not focusable. Footer is 3 columns on desktop, brand on its own row on tablets, 1 column on phones.
- Added `SERVICE_LINKS` and `SOCIAL` to `src/data/company.js` and 4 social icons to `Icon.jsx`. The 5 new services only have names for now; their Services page sections come in F5.
- Screenshots in plan/docs/build-evidence/f2/.

## 2026-11-26 (F1 logo set — merged)
- Approved DEC-066 (Kennedy approves on the owner's behalf), DEC-067 (header logo about 140 px wide, taller header), DEC-068 (section cycle: branch, pull request, PROGRESS.md, wait for merge).
- Built F1 on branch `section/a-f1-logo-set`: header uses the transparent full-colour logo (WebP, 1x/2x), footer uses the all-white logo without the white box, print brochure uses the colour logo. Header height 84 → 104 px desktop, 74 → 100 px phones.
- Added favicons, app icons, `site.webmanifest`, Windows tile tags and the social share image (`/images/brand/og-image-1200x630.jpg`) with Open Graph and Twitter tags in `index.html`.
- Removed the old `public/favicon.png` and `src/assets/logo.jpg`, `logo-520.jpg`. Updated README.md and CPANEL_DEPLOYMENT.md file lists.
- Screenshots for the review in plan/docs/build-evidence/f1/.
- Plan: created plan/PROGRESS.md; updated AGENTS.md, plan/README.md, BUILD_PLAN, MASTER_CHECKLIST, BRAND_AND_CONTACTS, PROJECT_SCOPE (outdated "logo awaiting review" lines fixed).

## 2026-11-25 (late night, dashboards)
- Approved DEC-065: admin and agent dashboards built as Laravel pages. PND-012 closed; backend section 15 unblocked.

## 2026-11-25 (late night, languages and locations)
- Approved DEC-063 (English at launch) and DEC-064 (Dar es Salaam areas first for search). PND-013 and PND-014 closed. Updated BUILD_PLAN, BACKEND_CHECKLIST, PROJECT_SCOPE and MASTER_CHECKLIST.

## 2026-11-25 (late night, plan in repo)
- Approved DEC-060 (logo set), DEC-061 (international audience), DEC-062 (plan stored in the repo for any AI agent). Added PND-013 (launch languages) and PND-014 (location list).
- Moved the plan into the repo under plan/. Added AGENTS.md (agent-neutral working rules, replaces the old CLAUDE.md rules), a short CLAUDE.md pointer, plan/README.md (index) and plan/docs/BUILD_PLAN.md. No code changed.

## 2026-11-25 (night, review answers)
- Approved DEC-047 to DEC-059 from Alex's answers to docs/FRONTEND_REVIEW.md: indexable URLs from property details, Tanzania FAQ, only info@ shown with routing by type, approx. conversion, per-listing price options incl. From/Price on request, newsletter kept, Google Maps links removed, photo/SEO/code fixes, Tanzanian-law legal drafts, extended services, simplified footer with unlinked social icons, modern hero/services/blog, frontend and backend built together.

## 2026-11-25 (night, frontend review)
- GitHub access given. Reviewed kenju20/Masaki_green_realty and wrote docs/FRONTEND_REVIEW.md (suggestions only, no code changed). Recommended Laravel pages for the dashboards (PND-012, awaiting Alex).

## 2026-11-25 (evening, master checklist)
- Created project-management/MASTER_CHECKLIST.md: everything so far by area, with a Waiting on Alex list. No new decisions.

## 2026-11-25 (evening, team wording)
- Approved DEC-046: team bios kept in original wording, no job titles beyond the profile. Updated docs/TEAM.md.

## 2026-11-25 (evening, team bios)
- Approved DEC-045: team photo 1 is Ms. Joy Samuel Massawe. Renamed team photo files by name, rewrote assets/team/README.md, created docs/TEAM.md (original bios plus suggested clean-up awaiting Alex).

## 2026-11-25 (evening, translation and team)
- Approved DEC-042 (Google Translate for other languages), DEC-043 (team photo 2 is Mr. Shabani Mseba Hassani) and DEC-044 (team section shows only Mr. Mseba and the lady; other bios removed). Updated assets/team/README.md and BACKEND_CHECKLIST.md blockers. Photo 1's details awaited from Alex.

## 2026-11-25 (evening, team photos)
- Saved two team photos from Alex for the About page in assets/team/ (originals plus 800 and 400 px square crops, WebP and JPG) with a README. Not yet matched to the profile bios: awaiting Alex.

## 2026-11-25 (after final check)
- Approved DEC-038 (company WhatsApp number, click-to-chat), DEC-039 (per-listing price display option), DEC-040 (multilingual site), DEC-041 (agent applications need basic details only). PND-001, PND-005, PND-009 decided; added PND-012 (where the dashboards are built).
- Created docs/BACKEND_CHECKLIST.md. Updated PROJECT_SCOPE.md.

## 2026-11-25 (final consistency check)
- Clerical fixes only, all following existing decisions (no new decisions):
  - Plan doc: status note, DEC-036/DEC-037 rows, superseded markers on DEC-018 and DEC-029, removed stale map, watermark, saved-search, Google sign-in and "emails not active" text, updated enquiry statuses, video upload, Super admin rule, MariaDB, hosting and deployment notes, open-questions list, doc status in the phasing section.
  - DECISIONS.md: DEC-026 note (no Composer, not "unconfirmed"), PND-011 points to DEC-030.
  - HOSTING.md: document root and uploads steps aligned with DEPLOYMENT.md.
  - PROJECT_SCOPE.md: covers DEC-036/037, brand assets row, clearer no-terminal row.
  - Logo README: removed stale "watermark-free" wording.

## 2026-11-25 (night, latest)
- DEC-037: created the website logo set in assets/brand/logo/ (64 files: master PNGs, PNG/WebP web sizes, SVGs, favicons and app icons, site.webmanifest, social share images, PREVIEW.png, README.md with HTML head tags) plus assets/brand/masaki-logo-set.zip. Updated docs/BRAND_AND_CONTACTS.md §1. Awaiting Alex's review.

## 2026-11-25 (night, later)
- Approved DEC-036: six company email addresses are live (adds admin@). Saved the logo to assets/brand/masaki-logo.png. Created docs/BRAND_AND_CONTACTS.md (logo rules, colours, contacts, email routing). Updated DEPLOYMENT.md mail settings and PROJECT_SCOPE.md.

## 2026-11-25 (night)
- Approved DEC-031 (server-side SEO HTML for property pages), DEC-032 (no maps), DEC-033 (basic client login/register only), DEC-034 (videos stored on cPanel hosting), DEC-035 (build section by section and report each step).
- PND-006 closed. DEC-016 narrowed by DEC-033.
- Created docs/DEPLOYMENT.md (full manual deployment, cron setup and fallback) and CLAUDE.md (AI working rules). Updated docs/PROJECT_SCOPE.md.

## 2026-11-25 (evening, later)
- Approved DEC-030: no watermarking on photos or videos. DEC-018 and DEC-029 marked Superseded. HOSTING.md updated.
- Created docs/PROJECT_SCOPE.md: in scope, out of scope, hosting limits, undecided items and unapproved suggestions.

## 2026-11-25 (evening)
- Approved DEC-029: videos are not watermarked, only photos. DEC-018 marked Partly superseded; PND-011 closed. HOSTING.md updated.

## 2026-11-25 (late afternoon)
- Confirmed hosting has no SSH, Composer or FFmpeg. Added a no-SSH deployment procedure to docs/HOSTING.md, noted automated deployment is not possible for now (DEC-013), and added PND-011 for video watermarking.
- Recorded server details from cPanel: Basic shared package, cPanel 138, Apache 2.4.71, MariaDB 10.11.19. Created docs/HOSTING.md (hosting compatibility report) and updated PND-003.

## 2026-11-25 (afternoon)
- Approved DEC-026 (Laravel, manual cPanel deployment), DEC-027 (pre-render React pages for search engines) and DEC-028 (only Super admin manages admin users, settings and deletions).
- Recorded hosting fact: PHP 8.5 is installed. PND-002, PND-004 and PND-008 marked Decided; PND-003 marked Partly known.

## 2026-11-25
- Approved DEC-021 to DEC-025: Bank of Tanzania exchange rate (agent price stays official), PHP backend with manual cPanel deployment and full SQL files, admin approval for every listing, company profile with team bios as the content source, and the existing React frontend kept as the real site.
- PND-007 marked Decided. PND-002 and PND-004 marked Partly decided. Added PND-008 (indexing for React pages), PND-009 (languages) and PND-010 (currency display).
- Created this DECISIONS.md and CHANGELOG.md, based on the draft PROJECT_DECISION_REGISTER.

## 2026-11-24
- Approved DEC-014 to DEC-020: agents apply and are approved by admin, Super admin and Admin roles, client accounts, admin sees all leads, watermarking of photos and videos, admin control of agent details, and automatic currency conversion.
- DEC-007 marked Partly superseded by DEC-020.
- Still to do: update PROJECT_REQUIREMENTS.md (§6.4, §6.10, §14, §18), README.md (§8, §15) and CLAUDE.md (§4.4) to match these decisions.

## 2026-11-17
- DEC-001 to DEC-013 approved (from the original draft decision register).
