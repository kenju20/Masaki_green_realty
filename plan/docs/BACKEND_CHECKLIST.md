# Backend Checklist — Masaki Green Realty

Status: draft for Alex's review, 2026-11-25. Nothing is built yet: every item is **Not started**.
Stack: Laravel on PHP 8.5, MariaDB 10.11, Basic shared cPanel with no SSH, Composer or FFmpeg (docs/HOSTING.md). The existing React frontend talks to this backend.
Rule (DEC-035): sections are built **one at a time, in this order**. Before each section the AI agent says what it will build; after it, the agent reports and waits for Alex's go-ahead.

Status key: `[ ]` Not started · `[~]` In progress · `[x]` Done and tested · **Blocked** = waiting on a decision or access.

---

## Before section 1 starts (blockers)

- [x] **Access to the React frontend repository**: given; backend lives in `backend/` of the same repo (DEC-081).
- [x] **Dashboards**: Laravel server pages (DEC-065).
- [x] **Languages at launch**: English only (DEC-063). Later languages via Google Translate (DEC-042), which needs a Google Cloud account with billing and an API key.
- [x] **Locations**: start with Dar es Salaam areas; admin adds more (DEC-064).
- [ ] **Cron Jobs available on the plan?** (affects section 9 and 12; fallback exists).
- [ ] **PHP extensions** ticked in cPanel (list in docs/DEPLOYMENT.md §2.1).

---

## 1. Project setup
Status: done, merged 2026-11-26 (PR #17, DEC-081).
- [x] Laravel 13 (PHP 8.3–8.5) in `backend/`; Composer targets PHP 8.3 so `vendor/` runs on 8.5
- [x] `.env.example` with every setting (no secrets), production defaults (`APP_DEBUG=false`), checked by a test
- [x] App runs from `public_html` with code outside it: `index.php` sets the public path to its own folder (DEPLOYMENT.md §2.2)
- [x] Uploads saved to `public_html/uploads` through the `uploads` disk and `UPLOADS_PATH` (no `storage:link`)
- [x] Error logging to daily files (14 days), no error details shown to visitors (tested)
- [x] Docs created: backend/README.md, DATABASE_SCHEMA.md (placeholder until B2), TASK_TRACKER.md, KNOWN_ISSUES.md

## 2. Database and SQL files
Status: done, merged 2026-11-26 (PR #18, DEC-082).
- [x] Migrations for every table: 32 tables (docs/DATABASE_SCHEMA.md). Uses Laravel's `password_reset_tokens`; adds `property_amenity`, `post_tag`, `job_batches`, `failed_jobs`, `newsletter_subscribers`. No `sessions`/`cache` tables (files, DEC-081)
- [x] Seed data: 9 categories, 16 amenities, 11 locations, 5 price display options, 11 site settings, first Super admin (no password). Availability, publication, application and enquiry statuses are fixed lists (enums) in the tables
- [x] `schema.sql` + `seed.sql` for MariaDB 10.11 in `backend/database/sql/`, built by `build-sql.sh`; tested by importing into a fresh MariaDB 10.11 database
- [x] Process for `upgrade-<version>.sql`: `backend/database/sql/README.md`
- [x] DATABASE_SCHEMA.md written

## 3. Login, roles and permissions
Status: done, merged 2026-11-26 (PR #19, DEC-083).
- [x] Roles: Super admin, Admin, Agent, Client (DEC-015, DEC-016); role and status never mass-assigned
- [x] Super admin only: admin users, site settings, permanent deletions (DEC-028) — abilities `manage-admin-users`, `manage-settings`, `delete-permanently`
- [x] Staff sign-in pages: /admin/login (Super admin, Admin) and /agent/login (agents), logout, forgot/reset password; placeholder dashboards until B15
- [x] Client register / log in / log out / reset password / edit profile as JSON for React (DEC-033), cookie sessions via Laravel Sanctum
- [x] Email verification for clients; 5 attempts per minute then lockout; session renewed at sign-in; secure HttpOnly cookies
- [x] Permission checks through abilities and the `role:` middleware, tested per role (record-level policies for listings and leads arrive with their models in B5, B10)

## 4. Agents
Status: done, merged 2026-11-26 (PR #22, DEC-086 to DEC-088).
- [x] Application form, basic details only (DEC-041): name, email, phone, photo, short bio, areas, specialty, agree to terms — JSON `POST /api/agent-applications` for the React page (F21). Required: name, email, phone, terms. Photo JPG/PNG/WebP ≤ 5 MB, stored as uploaded until B6. 5 per hour per visitor; no second open application or existing account
- [x] Application statuses: Submitted, Under review, More info needed, Approved, Rejected; email at each change (sent for real from B11)
- [x] Admin review queue: approve, reject with reason, request more info (private update link, DEC-087) — `/admin/agents/applications`
- [x] Approval creates the agent account and sends a set-password email
- [x] Suspend / reactivate agent (listings hidden, not deleted — the hiding is enforced with listings in B5)
- [x] Agent public profile; admin chooses which agent details show, per agent (DEC-019, DEC-086) — `GET /api/agents/{slug}`; admin pages `/admin/agents`

## 5. Properties and approval
Status: done, merged 2026-11-26 (PR #23, DEC-089 to DEC-092).
- [x] Property fields (category, sale/rent and term, location, price, currency, price display, bedrooms, bathrooms, building and land size, floors, amenities, English text and highlights), category-aware validation (DEC-092)
- [x] Unique reference number (MGR-0009 onwards, DEC-091) and address from title + area + reference, fixed after first publishing (DEC-089)
- [x] Categories, amenities and locations managed by admin (`/admin/lists/…`; switched off, never deleted)
- [x] Availability: Available, Reserved, Sold, Rented, Unavailable; agents change it on live listings at once (DEC-090)
- [x] Publication: Draft, Pending review, Published, Archived; **every listing approved by admin** (DEC-023), send back with comments; other edits to a live listing send it back for approval (DEC-090)
- [x] Price, currency (TZS or USD) and per-listing price display option (DEC-039, DEC-051)
- [x] Featured flag (admin only); SEO fields per listing (admin)
- [x] Translatable title and description (DEC-040): English stored per language; other languages later (DEC-063)
- [x] Activity log of who created, edited, submitted, approved, sent back, archived, deleted
- [x] Public rule `Property::public()`: published, not deleted, agent not suspended (used by B7 and B14)

## 6. Photos and videos
Status: done, merged 2026-11-26 (PR #24, DEC-093, DEC-094).
- [x] Photo upload: type and size checks (JPG/PNG/WebP, 15 MB, 30 per listing, 15 at a time), resize and compress with GD to WebP 800 + 1600 px (never enlarged, EXIF orientation), cover photo, order, captions, ALT text
- [x] Video upload stored on hosting (DEC-034): 3 per listing, 100 MB each, MP4/WebM/MOV (DEC-093); no processing (no FFmpeg)
- [x] No watermarking (DEC-030)
- [x] Files removed when an image or video is deleted (a soft-deleted listing keeps its files so it can be restored); disk usage visible to Super admin on the dashboard
- [x] Agent photos resized to WebP 400 + 800 px (K-009)
- [x] The 8 real listings imported with their 61 photos (DEC-091): `php artisan listings:import-real --export=…` → `real-listings.sql` + `uploads/properties/`

## 7. Search and discovery API
Status: done, merged 2026-11-26 (PR #25).
- [x] Filters: sale/rent, category, region, city, neighbourhood, min/max price (within one currency), currency, bedrooms, bathrooms, size, amenities, availability, text search (Req §7) — `GET /api/properties`, same parameter names as the React Properties page
- [x] Sorting (featured, newest, price both ways with each currency kept together and "on request" last, size), pagination with exact counts, empty results
- [x] Similar properties (category 3, sale/rent 2, region 1, as the current site); comparison data for up to 4 listings, each price in its own currency (DEC-009) — `GET /api/properties/{slug}`, `/api/properties/compare`
- [x] Only published, approved listings visible to the public (`Property::public()`); search lists Available and Reserved; a Sold/Rented/Unavailable listing still opens by its address
- [x] Filter options with counts — `GET /api/property-filters`; 120 requests per minute per visitor

## 8. Currency
Status: done, merged 2026-11-26 (PR #26, DEC-095 to DEC-097).
- [x] `exchange_rates` table (rate, source, rate date, fetched time, who entered it) — from B2
- [x] Fetch TZS/USD from the Bank of Tanzania (DEC-021): feed checked — there is none, so the USD average is read from the Exchange Rates page table (DEC-096); `php artisan rates:fetch` (scheduled daily in B12)
- [x] Converted price as "approx." with the rate date; agent's price stays official — API `price.approx` and `GET /api/exchange-rate`; shown on the site in F19
- [x] Fallbacks: "Update now" button and manual rate entry for Super admin (`/admin/exchange-rate`); failed fetch keeps the last good rate

## 9. Multilingual (DEC-040)
- [x] Interface text in language files (English at launch; ready for more, DEC-063) — backend and email text use `__()`; the React interface text moves to language files when a second language is added (DEC-107)
- [ ] Translatable content: properties, pages, services, FAQ, blog — properties done in B9 (API `?lang=`, English fallback); pages, services, FAQ and blog with content management (B13); category, amenity and area names stay English for now (K-024)
- [x] Language in URLs (e.g. `/en/...`, `/sw/...`), hreflang tags, language switcher data for the frontend — English keeps today's addresses, other languages `/sw/...` (DEC-107); `GET /api/languages`; hreflang tags are added with the first translated pages
- [x] Google Cloud Translation on save (DEC-042): stored, editable by admin, marked machine translated; retry if the API fails — `Translator`, `ListingTranslations`, hourly `translations:fill`; off until a key and a second language are set. The admin screen to edit other-language text comes with the first added language
- [x] Missing translation falls back to English

## 10. Enquiries and leads
- [x] Property enquiry and general contact forms; spam protection and validation — `POST /api/enquiries`: validation, consent, spam-trap field, 5 per 10 minutes (DEC-104). React forms connect in F23
- [x] Routing by type: sale to sales@, rent to rentals@, general to info@, management to management@, support to support@, agent and approval items to admin@ (docs/BRAND_AND_CONTACTS.md) — mailbox stored on each lead; emails sent in B11
- [x] Copy to the listing's agent; admin sees all leads (DEC-017); reassign lead — agents see their leads without visitor contact details (DEC-104); the email copy comes in B11
- [x] Statuses: New, Pending Follow-up, Contacted, Qualified, Converted, Closed; internal notes
- [x] CSV export for admin (spreadsheet formulas escaped)
- [x] WhatsApp click-to-chat links use the company number with the property reference (DEC-038) — checked in B10, already in place

## 11. Emails
- [x] SMTP through info@ (password only in `.env` on the server); Super admin > Email shows the settings in use (never the password) and sends a test email (DEC-105)
- [x] Templates: enquiry received (visitor), new lead (staff and agent), application received / approved / rejected / more info, listing submitted / approved / sent back, password reset, email verification — branded layout with logo and company footer. English only for now; text is translatable for B9 (DEC-105)
- [x] Database queue sent by cron; send immediately if cron is unavailable — B12: queued emails, sent by the schedule, or straight after the page when cron isn't running; 3 tries, then Super admin > Email > Failed emails (DEC-106)

## 12. Scheduled jobs
- [x] Laravel schedule: daily exchange rate (09:00 EAT, retry 12:00 only if that failed), queued emails every run, daily clean-up of rejected applications (DEC-088), weekly tidy-up (`routes/console.php`)
- [x] One cPanel cron line (DEPLOYMENT.md §2.8); fallbacks tested with cron switched off — the site detects cron; Super admin > Email shows the last run

## 13. Content management
- [x] Pages: Home sections, About, Services, FAQ, Privacy, Terms, Cookies — FAQ and legal pages done in B13b (DEC-112); Home, About and Services text stays in the code (DEC-110)
- [x] Team members with bios (DEC-024); testimonials (genuine only) — team done in B13b (DEC-112); testimonials wait for genuine ones (DEC-110)
- [x] Insights/Blog: drafts, publish, schedule, archive, categories, tags, images, SEO fields, preview — B13a (DEC-111); the website reads them in F26
- [x] Site settings: contacts, social links, analytics IDs (Super admin) — B13c (DEC-113): contacts and social links, Clear cache; no analytics IDs (the site uses no analytics)

## 14. SEO
- [x] Server-rendered HTML for property pages: title, meta, main details, price in both currencies, structured data (DEC-031, DEC-116)
- [x] Meta and canonical for all other pages; pre-rendered React pages served correctly (DEC-027); readable HTML for Insights, articles, FAQ and legal pages (DEC-116)
- [x] `sitemap.xml` (all languages) and `robots.txt` (search engines allowed only on the live site) — B14
- [x] SEO checklist and completeness indicator before publishing (Req §10.2): advice and a score, never blocking (DEC-116)
- [x] Rule for sold / rented / archived property pages: sold and rented stay online, not indexed, out of the sitemap; archived or deleted answer "gone" (410) with similar listings (DEC-116)

## 15. Admin and agent dashboards
- [x] Built as Laravel server pages (DEC-065), same brand look as the public site; one menu on every page, My profile in the top bar — B15
- [x] Admin: overview (items waiting, recent work, site health and disk space for the Super admin), approvals (agents, listings), properties, enquiries, content, blog, users (Super admin), settings, activity log (Super admin), cache clear button (DEC-117)
- [x] Agent: overview, my listings, media, listing status and comments, my leads, my profile (own public details and password) (DEC-117)

## 16. PDF brochures
- [x] Branded, print-friendly PDF generated from the property record (DEC-010), using the logo set (DEC-037) — B16, dompdf (DEC-118)
- [x] Price, currency and price display option shown correctly: both currencies with the rate note, "From", "/ month", "Price on request" with no amount

## 17. API for the React frontend
- [x] Endpoint list matched to the existing frontend: 26 of 33 addresses used by the website, 7 kept for later (plan/docs/API.md, B17)
- [x] Consistent JSON errors and validation messages: one plain-words shape (DEC-119); English now, Swahili file added when Swahili is switched on (DEC-107)
- [x] Login sessions for the frontend (Laravel Sanctum, same domain) — installed and approved in B3 (DEC-083)
- [x] API notes in docs for the frontend: plan/docs/API.md, checked by a test

## 18. Security and privacy
- [x] Input validation, CSRF, rate limits on forms and login, upload checks; plus browser headers and content security policy, uploads folder rules, and a test that every staff page needs sign-in and the right role (B18, DEC-120)
- [x] Personal data: consent checkbox on forms, privacy policy, access limited by role; PDPA 2022 rights (access, deletion) through the Personal data requests page and automatic clean-up as the Privacy Policy promises (DEC-120). Still with the owner: PDPC registration, hosting country, legal@ mailbox, lawyer review
- [r] Backups: schedule and restore steps in DEPLOYMENT.md §5, rehearsed locally 2026-11-27; the drill on the server before go-live is T-012

## 19. Testing
- [x] Automated tests per section (roles, approvals, search filters, currency, enquiries routing): 315 Laravel tests, 13 browser journeys on desktop and phone, run by GitHub Actions on PHP 8.3 and 8.5 (B19, DEC-121)
- [x] Manual test steps for each section in the section report; the full manual test for a new install is in plan/docs/TEST_PLAN.md §3
- [r] Full checklist from DEPLOYMENT.md §2.9: rehearsed on a server-like install on 2026-11-27, all 27 checks passed (TEST_PLAN.md §4); the test install on cPanel is B20

## 20. Release
- [x] Build script: `composer install --no-dev`, frontend build and pre-render, zip with `vendor`, `schema.sql`, `seed.sql`, `.env.example`, release notes — `scripts/release.sh`, published by GitHub on a version tag after an install test on PHP 8.5 (B20, DEC-122)
- [ ] Test install on the cPanel account (or a subdomain) before going live: `staging.masakigreenrealty.co.tz`, DEPLOYMENT §2.10 and TEST_PLAN §3 (T-013)
- [ ] Go-live only with Alex's approval, after a backup: plan/docs/GO_LIVE.md (T-014)
