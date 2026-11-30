# Masaki Green Realty — backend (Laravel)

The backend for masakigreenrealty.co.tz. **Read the repo-root [AGENTS.md](../AGENTS.md) and [plan/README.md](../plan/README.md) first**: the owner approves every change, and the plan in `plan/` is the source for what is built.

| Item | Value |
| --- | --- |
| Framework | Laravel 13 (supports PHP 8.3–8.5) — DEC-026, DEC-081 |
| PHP | Server: 8.5. Composer targets 8.3 (`config.platform.php`), so `vendor/` runs on 8.3, 8.4 and 8.5 |
| Database | MariaDB 10.11 (tables arrive in B2) |
| Hosting | Basic shared cPanel: no SSH, no Composer, no FFmpeg on the server (plan/docs/HOSTING.md) |
| Public site | The React app in the repo root (served by Laravel from F15) |
| Dashboards | Laravel server pages (DEC-065, B15) |

## Local development

```bash
cd backend
composer install                  # needs PHP 8.3+ and Composer on your computer
cp .env.example .env              # then edit for local use:
#   APP_ENV=local, APP_DEBUG=true (local only), DB_CONNECTION=sqlite (or a local MariaDB),
#   APP_URL=http://127.0.0.1:8000, SESSION_SECURE_COOKIE=false (no HTTPS locally),
#   MAIL_MAILER=log, UPLOADS_PATH= and UPLOADS_URL= left empty (uploads go to public/uploads)
php artisan key:generate
php artisan serve                 # http://127.0.0.1:8000/up should say OK
php artisan test                  # run the tests
```

## How it fits shared hosting (plan/docs/DEPLOYMENT.md)

- **Code outside `public_html`.** On the server the app lives in `/home/CPUSER/masaki-app`. `public/index.php` is copied into `public_html` with its three paths changed, and its line `$app->usePublicPath(__DIR__);` makes `public_html` Laravel's public folder.
- **Uploads without `storage:link`.** Photos, videos and brochures use the `uploads` disk (`config/filesystems.php`), which writes to `UPLOADS_PATH` (`public_html/uploads` on the server) or `public/uploads` locally.
- **No `artisan` on the server.** Database changes ship as `.sql` files (B2); scheduled jobs run from one cPanel cron line (B12); caches are cleared with an admin button (B15).
- **Errors** are written to `storage/logs/laravel-YYYY-MM-DD.log` (14 days) and never shown to visitors (`APP_DEBUG=false`).

## Sign-in and permissions (B3, DEC-083)

| Who | Where | How |
| --- | --- | --- |
| Super admin, Admin | `/admin/login` → `/admin` | Laravel pages (DEC-065) |
| Agent | `/agent/login` → `/agent` | Laravel pages; agents can't use the admin page and vice versa |
| Client | `/api/auth/*` (register, login, logout, session, me, profile, password, forgot/reset, verify email) | JSON for the React account pages at `/account…` (F20); cookie sessions through Laravel Sanctum. `GET /api/auth/session` always answers 200 (`user` or null) |

- Abilities are defined once in `app/Providers/AppServiceProvider.php` (`manage-admin-users`, `manage-settings`, `delete-permanently` for Super admin; `manage-agents`, `approve-listings`, `view-all-leads`, `manage-content` for Admin too; `manage-own-listings` for agents too; `edit-own-profile` for everyone). Suspended accounts have none. Areas are closed with the `role:` middleware.
- Sign-in locks for a minute after 5 failed attempts (per email and IP). Passwords need at least 10 characters. Clients must verify their email before signing in.
- Staff sign-ins and password resets are written to `activity_log`.

## Agents (B4, DEC-014, DEC-041, DEC-086, DEC-087)

| What | Where |
| --- | --- |
| Apply (React page in F21) | `POST /api/agent-applications` (multipart: name, email, phone, photo, bio, areas, specialty, accept_terms) |
| "More info needed" update (private link) | `GET`/`POST /api/agent-applications/{id}?expires=…&signature=…`; link `/become-an-agent/update/{id}` |
| Public profile (React in F22) | `GET /api/agents/{slug}`: only the details the admin allows |
| Admin review | `/admin/agents/applications` (Super admin, Admin) |
| Admin agents | `/admin/agents`: website details per agent, suspend, reactivate |

- Every status change emails the applicant (`App\Notifications\AgentApplicationUpdate`) and is written to `activity_log`.
- Approval creates the `agent` user (no password), `agent_profiles` and `agent_display_settings`, then emails a set-password link (normal reset expiry; "Forgot password" on `/agent/login` works too).
- Photos go to the `uploads` disk under `agents/applications/`.
- Locally `LOG_LEVEL=warning` hides logged emails; use `LOG_LEVEL=debug` to see them in `storage/logs`.

## Listings (B5, DEC-023, DEC-089 to DEC-092)

| Who | Where |
| --- | --- |
| Agents: own listings, add, edit, send for approval, change availability | `/agent/listings` |
| Admins: all listings by status, add (company or for an agent), edit, approve / send back with a comment / archive, featured, SEO | `/admin/listings` |
| Super admin: delete (soft delete) | `/admin/listings/{id}` (DELETE) |
| Admins: categories, amenities, locations, price display options | `/admin/lists/{categories,amenities,locations,price-display}` |

- `App\Models\Property`: reference `MGR-0009` onwards (1–8 kept for the real listings, B6), address `title-area-reference` fixed once published, `Property::public()` = published + not deleted + agent not suspended.
- `App\Support\PropertyInput`: the form rules, including category rules from `Category::NOT_ALLOWED` (keyed by category slug, which never changes).
- Agent edits to a live listing: availability only → applies at once; anything else → back to Pending review (hidden).
- **Location** (B21, DEC-124): a type-to-search box (`public/js/staff.js`) over the plain list. Suggestions from `GET /admin/locations/search?q=` and `/agent/locations/search?q=` (staff only, 60/min). "Add …" sends `new_location[area|city|region]`; `PropertyInput` reuses a match (ignoring capitals and spaces, `App\Support\Locations`) or creates the location in the listing's transaction. Agents' additions are unreviewed: Admin > Lists > Locations > Needs review (approve, rename, merge), and such a listing can't be approved until its location is reviewed.

## Photos and videos (B6, DEC-030, DEC-034, DEC-078, DEC-093, DEC-094)

- On the agent and admin listing pages: upload photos (JPG/PNG/WebP, 15 MB, 30 per listing, 15 at a time), cover, order, caption, ALT text; videos (MP4/WebM/MOV, 100 MB, 3 per listing).
- `App\Support\ImageProcessor` (GD, no packages) saves `properties/<reference>/<name>-800.webp` and `-1600.webp` (never enlarged; EXIF orientation); `property_images.path` is the 1600 copy. Agent photos: `-400`/`-800`.
- An agent's media change on a live listing sends it back for approval; admin changes don't.
- Super admin dashboard shows disk space used by uploads (`App\Support\DiskUsage`).
- `php artisan listings:import-real [--export=DIR]` imports the 8 real listings from `database/data/real-listings.json` and `../plan/assets/photos-original/`; with `--export` it writes `real-listings.sql` (lists looked up by slug) and the photo files for the first installation (DEPLOYMENT.md).

## Public listings API (B7, DEC-008, DEC-009)

Read-only, public listings only (`Property::public()`), 120 requests a minute per visitor. Used by the React site from F17.

| Endpoint | What |
| --- | --- |
| `GET /api/properties` | Search. Parameters (same names as the React Properties page): `tx` (sale/rent), `cat` (slug or name), `region`, `city`, `area`, `cur` (TZS/USD), `min`/`max` (only with `cur`), `beds`/`baths` (at least), `smin`/`smax` (m², building size or else land size), `status` (available/reserved), `am` (amenities, `|`-separated, all required), `q` (words), `sort` (featured, newest, price-asc, price-desc, size-desc), `page`, `per_page` (1–48, default 12). Returns `data` (cards) and `meta` (total, page, last_page, from, to, `mixed_currency_price_sort`) |
| `GET /api/properties/{slug}` | One listing: details, photos (800/1600), videos, amenities, the agent's allowed details (DEC-086), `similar` (3). Sold/rented listings open too (`available: false`) |
| `GET /api/properties/by-refs?refs=…` | Up to 50 listings in the order asked, any availability (Saved, recently viewed; F17) |
| `GET /api/properties/compare?refs=MGR-0001,MGR-0002` | Up to 4 listings; each price in its own currency; `not_found` lists unknown or hidden references |
| `GET /api/property-filters` | Categories, locations (region → city → area), amenities, currencies, availability, sorts, each with the number of listings in search |

- Search lists Available and Reserved listings, as the current site does. Prices are returned exactly as entered; "Price on request" hides the amount. No conversion here (B8).
- Code: `App\Support\PublicListings` (filters, sorting, similar), `App\Support\PropertyPresenter` (JSON shapes).

## Enquiries and leads (B10, DEC-017, DEC-049, DEC-080, DEC-104)

- `POST /api/enquiries` (5 per 10 minutes per connection): `name`, `email` and/or `phone`, `message`, `consent` (must be true), and either `type` (the visitor's "What is this about?" choice, `Enquiry::TYPES`) or `property` (a public listing's reference; the listing decides sales@/rentals@ and links its agent). Optional `source` (`contact_form`, `service_form`). A filled hidden `website` field is treated as spam: answered 201, nothing kept.
- Each lead stores its mailbox route (`Enquiry::MAILBOXES`); emails are sent in B11.
- Pages: `/admin/enquiries` (all leads, contact details, filters, reassign, CSV export) and `/agent/enquiries` (leads on the agent's listings and leads assigned to them; status and notes; no visitor phone or email). Record checks in `App\Policies\EnquiryPolicy`. Leads are closed, never deleted.

## Emails (B11, DEC-105)

- Sent with Laravel notifications through SMTP (`MAIL_` settings in `.env`; locally `MAIL_MAILER=log`). `App\Support\Mailer::send()` sends straight away and logs a failure instead of breaking the page; B12 moves sending to the queue.
- Emails (`app/Notifications`): `NewLead` (routed mailbox, Reply-To the visitor), `LeadForAgent` (no visitor phone or email, DEC-104), `EnquiryReceived` (visitor), `StaffAlert` (admin@: agent applications, listings waiting for approval), `ListingReviewed` (agent: approved / sent back), `AgentApplicationUpdate` (applicant), `TestEmail`.
- Look: `resources/views/vendor/mail` (logo `public/images/brand/masaki-logo-email-320w.png`, brand colours, company footer from `config/company.php`). Text uses `__()` so a second language can be added (B9).
- Super admin `/admin/email`: settings in use (never the password) and "Send test email" (5 per 10 minutes).

## Pages sent with their content (F26a, DEC-114)

- `SpaController::initialData()` puts the API answers a page needs into the HTML it sends (`window.__MGR_DATA__`, keyed like the React `useApi` requests, e.g. `/faq?`, `/insights?per_page=50`), safely escaped. Home, Insights, each article, FAQ, the legal pages and About.
- Unpublished or unknown articles (`/insights/{slug}`) get status 404.
- Insights, FAQ and the legal pages aren't pre-rendered any more (they change in the admin); since B14 they arrive with readable search-engine HTML instead.
- Every page also carries `/settings?` (company details, F26b); the React `CompanyProvider` (`src/lib/company.jsx`) applies them after loading. The `<noscript>` message is filled in from Settings.

## Site settings (B13c, DEC-113)

- Super admin `/admin/settings` (`manage-settings`): company details and social links in the `settings` table (`App\Models\Setting`, cached, cleared on save). At start-up `Setting::applyToConfig()` copies them over `config('company.*')`, so emails follow them; `config/company.php` stays the fallback.
- `POST /admin/settings/clear-cache`: `optimize:clear` plus the settings cache (DEPLOYMENT.md §3).
- API `GET /api/settings`: public company details only; `social` lists only networks with a link.

## FAQ, legal pages and team (B13b, DEC-112)

- Admin `/admin/faq` and `/admin/team` (`manage-content`); `/admin/legal` (`manage-settings`: Super admin only). Team permanent delete needs `delete-permanently`.
- FAQ: `faq_groups` (name, note, order, shown) and `faqs` (question, answer in the simple editor, order, shown). API `GET /api/faq`: shown groups with shown questions, each `{q, a, blocks}`.
- Legal pages: `pages` (`privacy`, `terms`, `cookies`; `show_draft_notice`) + `page_translations.content` = `{intro, updated, sections: [{title, body}]}`; saving sets `updated` to today. API `GET /api/pages/{key}`.
- Team: `team_members` (bio paragraphs separated by blank lines; photo 400/800 WebP in `uploads/team/`). API `GET /api/team`.
- `php artisan content:import-current [--export=dir]`: today's FAQ, legal text and team from `database/data/current-content.json` and `src/assets/team`, plus `content.sql` and `uploads/team/` for the server. Since F26a the website reads this content from the API; the code copies are gone, and `current-content.json` keeps the original text for the import.

## Insights (B13a, DEC-110, DEC-111)

- Admin `/admin/insights` (`manage-content`: Admins and Super admin): drafts, preview, publish now / schedule (`status=scheduled`, live once `published_at` passes, no cron), archive, back to draft; permanent delete needs `delete-permanently`. Slug follows the title until first published. Cover photos via `ImageProcessor` (800/1600 WebP) in `uploads/insights/`.
- Article text: `App\Support\ArticleText` turns the simple editor format into `{h}`, `{p}`, `{list}` blocks (no HTML). Read time ≈ 200 words/minute.
- Categories: `blog_categories` in Admin > Lists (`insight-categories`), seeded by `BlogCategorySeeder`. Tags from a comma-separated field (`Tag::idsFor`).
- API (published only): `GET /api/insights` (`category`, `tag`, `per_page`), `GET /api/insights/{slug}`, `GET /api/insights/categories`.
- `php artisan insights:import-drafts [--export=dir]`: the current articles (`database/data/current-articles.json`) as drafts, and `insights-drafts.sql` for phpMyAdmin.

## Newsletter (F24, DEC-109)

- `POST /api/newsletter` (`email`, `consent` required, `source` home/footer; spam-trap `website`; 5 per 10 minutes): always the same answer. New or returning people get `NewsletterConfirm` (signed link, 7 days, `GET /api/newsletter/confirm/{id}` → `/newsletter/confirmed`). No second email within 10 minutes.
- `POST /api/newsletter/unsubscribe` (`token`, 48 characters) from the website page `/newsletter/unsubscribe?token=…`, which every subscriber has (`NewsletterSubscriber::unsubscribeUrl()`).
- Super admin `/admin/newsletter`: counts, list, CSV of confirmed subscribers with their unsubscribe links (formulas escaped).
- Database: `confirmed_at` (migration `2026_11_26_000700`; `database/sql/upgrade-f24-newsletter.sql` for databases installed before F24).

## Languages (B9, DEC-107)

- `config/languages.php`: switched-on languages from `SITE_LANGUAGES` (default `en`), names, `GOOGLE_TRANSLATE_KEY`.
- API: `?lang=xx` on any endpoint (`SetApiLocale`, `Content-Language` header); listing text falls back to English (`Property::text()`), with `locale` and `machine_translated` in the response. `GET /api/languages` gives the switcher data (`show_switcher` false while English only).
- Machine translation (`Translator`, Google v2 REST, key in a header): when English listing text is saved, old machine translations are removed and new ones made after the response (`ListingTranslations`); hourly `translations:fill` retries and backfills. Off until a key and a second language are set. Person-written translations are never overwritten.
- Pages: other languages under `/xx/...` (`SpaController`); English addresses unchanged; a prefix for a language that isn't on is a 404.

## Scheduled jobs (B12, DEC-106)

- Schedule in `routes/console.php`: heartbeat (`App\Support\CronStatus`), `rates:fetch` 09:00 and `rates:fetch --retry` 12:00 EAT, `applications:clean` 03:00 (rejected > 1 month, DEC-088), `brochures:clean` 03:15 (B16), weekly `auth:clear-resets` and `queue:prune-failed --hours=720`, and `queue:work --stop-when-empty` last on every run. One cPanel cron line every 5 minutes (DEPLOYMENT.md §2.8).
- Website emails are queued (`Notifications\Concerns\RetriesEmail`: 3 tries, backoff 60/300/900 s). Password reset and verification use `ResetPasswordEmail` / `VerifyEmailMessage` through `Mailer::send`. `TestEmail` stays immediate.
- No cron (no run in 15 minutes): `App\Support\Maintenance` sends queued emails after the response (`app()->terminating`) and runs the clean-up from the staff dashboard once a day.
- Super admin > Email: cron status, emails waiting, failed emails with "Try again" (`App\Support\FailedEmails`).

## Exchange rate (B8, DEC-020, DEC-021, DEC-095, DEC-096)

- `App\Support\ExchangeRates`: reads the USD average from the Bank of Tanzania Exchange Rates page (`BOT_RATES_URL`; no data feed exists), one row per trading date; refuses misreads (outside 1,000–10,000 TZS/USD, bad date) and keeps the last good rate. `php artisan rates:fetch` (daily via cron in B12).
- Super admin page `/admin/exchange-rate`: rate in use, history, "Update now", manual entry. Newest date wins; same date: the latest entry.
- API: every `price` has `approx` (other currency, TZS rounded to 1,000, USD to 1, with `rate`, `rate_date`, `source`) or null; `GET /api/exchange-rate`. The listing's own price and currency stay official.

## Public site (F15, DEC-047)

The React site (repo root) is served by Laravel for every public address. `npm run build:release` copies the build in: `resources/spa/index.html` (the page shell) and `public/assets/`, icons, share image, `site.webmanifest`. These copies are git-ignored. `robots.txt` and `sitemap.xml` are Laravel routes (B14).

- `app/Http/Controllers/SpaController.php` is the last route (`Route::fallback`). Known page addresses (listed in `SpaController::PAGES`, matching `src/App.jsx`) return 200; anything else returns the same page with 404, so React shows "Page not found". Keep the list in step when React pages are added (e.g. `/account` in F20).
- `/admin`, `/agent`, `/api`, `/up` and `/reset-password` are never the React site.
- Without a build, public addresses answer 503 with "run npm run build:release".
- **Pre-rendered pages (F16, DEC-027):** the release build also writes a finished page per public address to `resources/spa/pages/<address>.html` (home: `index.html`), listed in `src/entry-server.jsx`. Laravel sends the finished page when one exists and the address has no query; otherwise the shell. React then takes over the finished page in the browser.

## Releases

A release zip is the contents of this folder **with** `vendor/` (built with `composer install --no-dev --optimize-autoloader`), plus `.sql` files. The build script arrives in B20. Never include `.env`, logs, cached config or `node_modules`.

## Secrets

The repository is public. Passwords and keys go only into `.env` on the server. `.env` is git-ignored; `.env.example` must keep every secret empty (checked by `tests/Unit/ReleaseSafetyTest.php`).

## SEO (B14, DEC-116)

- `app/Support/Seo/Seo.php` builds a `SeoPage` per address (`Seo::for($path)`): title, description, canonical, share image and alt, robots, JSON-LD and readable HTML. Property pages (RealEstateListing + breadcrumbs), Insights and articles (Article), FAQ (FAQPage), legal pages. Every page gets the company (RealEstateAgent) from Settings.
- `SpaController::applySeo()` writes it into the page head; on the shell it also fills `<div id="root" data-server="seo">` with the readable HTML, which React replaces on load (`src/main.jsx`).
- Listings: sold, rented and unavailable are `noindex` and out of the sitemap; archived or deleted after being published answer 410 with similar listings (page and `GET /api/properties/{slug}` with `gone: true, similar: [...]`); drafts and unknown slugs 404.
- `SeoController`: `/sitemap.xml` and `/robots.txt`. Robots allows search engines only when `APP_ENV=production`.
- `app/Support/Seo/SeoCheck.php`: the advisory checklist and score on `/admin/listings/{id}/edit` and `/admin/insights/{id}/edit` (based on the saved version; never blocks).
- Tests: `tests/Feature/SeoTest.php`.

## Dashboards (B15, DEC-117)

| Page | Address | Who |
| --- | --- | --- |
| Admin home: items waiting, recent work on listings and content; site health and disk space (Super admin) | `/admin` | Super admin, Admin |
| Staff accounts: invite by email, change role, suspend, reactivate, send invitation again | `/admin/users` | Super admin |
| Activity log, filters by person, type and date | `/admin/activity` | Super admin |
| Edit an agent's public details | `/admin/agents/{id}` | Super admin, Admin |
| Agent home: listing counts, sent-back listings, leads | `/agent` | Agents |
| My profile: password (all staff), public details (agents) | `/admin/profile`, `/agent/profile` | Signed-in staff |

- Numbers: `app/Support/DashboardStats.php`. Action names: `app/Support/ActivityLabels.php` (add a label when adding a new `ActivityLog::record` action; unknown ones get a readable fallback).
- Rules: nobody changes or suspends themselves; at least one active Super admin always remains. Suspended staff are signed out on their next click (`EnsureRole`); a changed password signs out other devices (`AuthenticateSession` in the web group, `bootstrap/app.php`). Both work with file sessions.
- Agent photos: replacing a photo deletes the old file unless the agent's application still uses it. The profile address (slug) never changes.
- Tests: `tests/Feature/DashboardTest.php`.

## PDF brochures (B16, DEC-118)

- `GET /property/{slug}/brochure.pdf` (`BrochureController`): every listing visitors can open; drafts 404, archived or deleted 410; 20 per minute per visitor. `?lang=sw` uses that translation when the language is on.
- `app/Support/Brochure.php` builds the content from the listing (same rules as the API: price display, approximate price and rate note, agent details the admin allows) and renders `resources/views/brochure/property.blade.php` with **dompdf** (tables and simple CSS only; no outside addresses; DejaVu Sans font for ≈ and ²). Photos are cropped with GD and embedded as JPEG, because dompdf can't read WebP; the logo is `resources/brochure/masaki-logo.png`.
- Saved copies: `storage/app/brochures/{id}-{lang}-{fingerprint}.pdf`. The fingerprint covers everything printed, the photos and the layout file, so a change makes a new copy and the old one is deleted. `brochures:clean` removes copies unused for 30 days. Change `Brochure::LAYOUT_VERSION` after changing photo sizes in the code.
- Tests: `tests/Feature/BrochureTest.php`.

## API notes and errors (B17, DEC-119)

- Every API address, its parameters, answers, limits and the page that uses it: **[plan/docs/API.md](../plan/docs/API.md)**. `ApiErrorsTest` fails if `routes/api.php` and API.md list different addresses, so update API.md with any new address.
- Errors: `App\Exceptions\ApiErrors` (registered in `bootstrap/app.php`) gives every `/api/*` error the shape `{ "message": … }` (plus `errors` for 422 and `retry_after` for 429). Messages from `abort(404, '…')` in our code are kept; framework wording and internal details are replaced. Messages: `lang/en/api.php`; add `lang/sw/api.php` when Swahili is switched on.

## Security and privacy (B18, DEC-120)

| Protection | Where |
| --- | --- |
| Every staff page needs sign-in and the right role; the role is checked before any record is looked up | `routes/web.php`, `EnsureRole` (priority set in `bootstrap/app.php`); swept by `tests/Feature/SecurityTest.php` |
| Forms check their input; forged requests refused (CSRF on staff pages, Sanctum cookie for the API) | Controllers, `@csrf`, `src/lib/api.js` |
| Attempt limits: staff and client sign-in 5 per minute; forms as in `plan/docs/API.md`; brochures 20/min; invitations 20/hour | `routes/*.php`, `RateLimiter` in the sign-in controllers |
| Uploads re-saved by the server (photos) or checked for type and size (videos), stored under random names; nothing in `public/uploads` can run | `ImageProcessor`, `ListingMediaController`, `public/uploads/.htaccess` |
| Headers: content security policy (own site only, per-request nonce for the embedded data), X-Frame-Options, nosniff, Referrer-Policy, Permissions-Policy, HSTS on the live site | `App\Http\Middleware\SecurityHeaders`. Staff page scripts live in `public/js/staff.js`: don't add inline `<script>` or `onclick=` to pages |
| API errors never show internal details | `App\Exceptions\ApiErrors` (B17) |
| Personal data requests (find, download, delete) | `/admin/personal-data`, `App\Support\PersonalData`, Super admin only |
| Clean-up promised by the Privacy Policy: enquiries Closed/Converted anonymised after 24 months idle, unconfirmed newsletter sign-ups deleted after 30 days, rejected agent applications after 1 month, unused brochures after 30 days | `privacy:clean`, `applications:clean`, `brochures:clean` (schedule and no-cron fallback) |
| Package audits | `composer audit` and `npm audit` clean on 2026-11-27 |

## Testing (B19, DEC-121)

- Laravel: `php artisan test` (SQLite in memory; also passes on MariaDB with `DB_CONNECTION=mariadb DB_DATABASE=…`).
- Browser tests (from the repository root): `npm run e2e:prepare` once, then `npm run e2e` (`PW_CHROME=/usr/bin/google-chrome` to use a local Chrome).
- GitHub Actions runs everything on every pull request (`.github/workflows/tests.yml`), on PHP 8.3 and 8.5.
- What covers what, and the manual test for a new install: **[plan/docs/TEST_PLAN.md](../plan/docs/TEST_PLAN.md)**.

