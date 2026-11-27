# Deployment Guide — Masaki Green Realty

Status: draft, updated 2026-11-26 for B1 (Laravel 13 app in `backend/`, DEC-081). Folder names in §2.2, §2.4 and §2.6 match the code. Release zip and SQL file names are confirmed in B2 and B20.
Applies to: Basic shared cPanel hosting, PHP 8.5, MariaDB 10.11, Apache 2.4. No SSH, no Composer, no FFmpeg (docs/HOSTING.md).
Decisions: DEC-013, DEC-022, DEC-025, DEC-026, DEC-027, DEC-031, DEC-034.

Placeholders used below: `CPUSER` = your cPanel username, `example DB names` = whatever cPanel creates (it adds `CPUSER_` in front).

---

## 1. What a release contains

Each release is one zip file, built on a development computer, plus SQL files:

| Item | Contents |
| --- | --- |
| `masaki-app.zip` | The full Laravel app **including the `vendor` folder** (no Composer on the server) and the built React frontend inside Laravel's `public` folder |
| `database/sql/schema.sql` | Full database structure, 34 tables (first install only). Has no `DROP TABLE` lines |
| `real-listings.sql` + `uploads/properties/` | **First installation only:** the 8 real listings MGR-0001 to MGR-0008 and their photos (B6, DEC-091), made by step 5 below |
| `content.sql` + `uploads/team/` | **Once:** the website's current FAQ, Privacy/Terms/Cookies text and team with photos, for the admin (B13b, DEC-112), made by step 5 below |
| `insights-drafts.sql` | **Once:** the website's current Insights articles as drafts in Admin > Insights (B13a, DEC-111), made by step 5 below |
| `database/sql/seed.sql` | Starting data: 9 categories, 7 Insights categories, 16 amenities, 11 search areas, 5 price display options, site settings, first Super admin (no password, DEC-082). Statuses are fixed lists in the table structure |
| `database/sql/upgrade-<version>.sql` | Changes since the previous release (updates only; process in `backend/database/sql/README.md`) |
| `.env.example` | Settings template, with no real passwords |
| `RELEASE_NOTES.md` | What changed and any special steps |

Build steps on the development computer (done by the developer, not on the server):
1. In `backend/`: `composer install --no-dev --optimize-autoloader` (Composer targets PHP 8.3, so the `vendor` folder runs on the server's PHP 8.5; Laravel 13 supports PHP 8.3–8.5).
2. In the repo root: `npm ci` then `npm run build:release`. This builds the React site and copies it into the Laravel app: the page shell to `backend/resources/spa/index.html`, and the assets, icons, share image and `site.webmanifest` into `backend/public/` (F15). `robots.txt` and `sitemap.xml` are made by Laravel (B14): if an old `robots.txt` file is left in `public_html` from an earlier upload, delete it, or it hides Laravel's. It also pre-renders every public page (F16, DEC-027) into `backend/resources/spa/pages/`, and stops with a list of problems if any page lacks its heading or title. Laravel then serves the finished page for each public address (`/properties`, `/property/…`), the shell for other known addresses and for addresses with filters, and a 404 for unknown addresses.
3. `masaki-app.zip` = the contents of `backend/` (with `vendor`), not the repo root and not the `plan/` folder.
4. Export `schema.sql` and `seed.sql` with `bash database/sql/build-sql.sh` (local MariaDB 10.11), and write the upgrade file (`backend/database/sql/README.md`).
5. **First installation only:** on a fresh local database (`php artisan migrate:fresh --seed`), run `php artisan listings:import-real --export=../release/real-listings` in `backend/`. It converts the 61 original photos (plan/assets/photos-original/) to WebP and writes `real-listings.sql` and an `uploads/properties/` folder (about 9 MB). Then run `php artisan insights:import-drafts --export=../release` for `insights-drafts.sql` (B13a), and `php artisan content:import-current --export=../release` for `content.sql` and `uploads/team/` (B13b). Ship them with the release; they are not committed to the repository.
6. Do **not** include `.env`, `storage/logs/*`, cached config, `node_modules` or source maps.

---

## 2. First installation

### 2.1 Choose PHP and extensions
1. cPanel > Software > **MultiPHP Manager**: set the domain to **PHP 8.5**.
2. cPanel > Software > **Select PHP Version** > Extensions: make sure these are ticked: `pdo_mysql`, `mysqlnd`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `curl`, `zip`, `gd`, `intl`, `bcmath`.
3. cPanel > Software > **MultiPHP INI Editor** (domain): set
   - `upload_max_filesize = 256M` and `post_max_size = 260M` (videos are stored on the server, DEC-034; lower these if disk space is tight)
   - `memory_limit = 256M` (photo resizing on upload needs it, B6)
   - `max_file_uploads = 20` or more (agents upload up to 15 photos at a time, B6)
   - `max_execution_time = 120`

### 2.2 Upload the app (outside the public folder)
1. cPanel > **File Manager**: create the folder `/home/CPUSER/masaki-app`.
2. Upload `masaki-app.zip` into it and **Extract**.
3. Copy everything inside `/home/CPUSER/masaki-app/public` into `/home/CPUSER/public_html`.
4. Edit `/home/CPUSER/public_html/index.php` so its paths point at the app (three lines change: `storage`, `vendor`, `bootstrap`):
   - `if (file_exists($maintenance = __DIR__.'/../masaki-app/storage/framework/maintenance.php')) {`
   - `require __DIR__.'/../masaki-app/vendor/autoload.php';`
   - `$app = require_once __DIR__.'/../masaki-app/bootstrap/app.php';`
5. Leave the line `$app->usePublicPath(__DIR__);` in `index.php` as it is: it makes `public_html` Laravel's public folder (B1). Do not delete it.

Why: the app's code, `.env` and database settings stay outside `public_html`, so they can't be opened from a browser.

### 2.3 Folder permissions
In File Manager, set **755** on `masaki-app/storage` and `masaki-app/bootstrap/cache` (and their subfolders). If uploads fail, try **775**.

### 2.4 Uploaded photos and videos
There is no SSH, so `php artisan storage:link` can't be run. Instead, the app saves public uploads straight into `public_html/uploads` (photos, videos), through the `uploads` disk (B1). Create that folder with permission 755, and set `UPLOADS_PATH=/home/CPUSER/public_html/uploads` in `.env` (§2.6) so the cron jobs use the same folder. Back this folder up: it holds all property media. PDF brochures are saved in `masaki-app/storage/app/brochures` instead; they are made again automatically when needed, so they need no backup (B16).

The release puts a rule file `public_html/uploads/.htaccess` in this folder: nothing uploaded there can run as a program (B18, DEC-120). Files starting with a dot are hidden in File Manager: use **Settings > Show Hidden Files** to see it, and keep it when you replace or restore the folder.

### 2.5 Database
1. cPanel > Databases > **MySQL Databases**: create a database (e.g. `CPUSER_masaki`) and a user with a strong password; add the user to the database with **All Privileges**.
2. cPanel > **phpMyAdmin**: select the database > Import > `masaki-app/database/sql/schema.sql`, then Import > `masaki-app/database/sql/seed.sql` (download them from File Manager first, or upload them from the release). Character set: utf8mb4.
3. Check: the database shows 34 tables, and `users` has one row (`admin@masakigreenrealty.co.tz`, role `super_admin`, empty password).
4. **The 8 real listings (once):** Import `real-listings.sql` (from the release), then upload the release's `uploads/properties` folder into `public_html/uploads/` (so files end up in `public_html/uploads/properties/mgr-0001/…`). Check: 8 published listings and 61 photos. The file stops with a "Duplicate entry 'MGR-0001'" error if it was already imported; that is safe.
5. **Insights drafts (once, B13a):** Import `insights-drafts.sql`. Check: Admin > Insights > Draft shows 6 articles; nothing is public until an admin publishes them. A second import stops with "Duplicate entry".
6. **FAQ, legal pages and team (once, B13b):** Import `content.sql`, then upload the release's `uploads/team` folder into `public_html/uploads/`. Check: Admin > FAQ shows 6 groups and 28 questions, Super admin > Legal pages shows 3 pages, Admin > Team shows 2 people with photos. A second import stops with "Duplicate entry".
7. Never import `schema.sql` again on a live site. It has no `DROP TABLE` lines, so a second import stops with "table already exists" instead of wiping data; if you see that error, stop: the tables are already there.

### 2.6 Settings file (.env)
1. In `masaki-app`, copy `.env.example` to `.env` and edit it in File Manager:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://masakigreenrealty.co.tz`
   - `APP_KEY=` the key supplied with the release (generated on the build computer, unique per site, never shared)
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` from step 2.5
   - Mail: `MAIL_MAILER=smtp`, `MAIL_HOST=mail.masakigreenrealty.co.tz`, `MAIL_PORT=465`, `MAIL_SCHEME=smtps` (encrypted; use `smtp` only if the host gives port 587), `MAIL_USERNAME=info@masakigreenrealty.co.tz`, `MAIL_PASSWORD=` (type the mailbox password here on the server only), `MAIL_FROM_ADDRESS=info@masakigreenrealty.co.tz`, `MAIL_FROM_NAME="Masaki Green Realty"`. Check host and port in cPanel > Email Accounts > Connect Devices. Routing addresses are in docs/BRAND_AND_CONTACTS.md §5
   - `QUEUE_CONNECTION=database`
   - `UPLOADS_PATH=/home/CPUSER/public_html/uploads` and `UPLOADS_URL=https://masakigreenrealty.co.tz/uploads` (§2.4)
   - Keep `APP_TIMEZONE=Africa/Dar_es_Salaam`, `LOG_CHANNEL=daily`, `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true` and `SANCTUM_STATEFUL_DOMAINS=masakigreenrealty.co.tz,www.masakigreenrealty.co.tz` from the template (sign-in needs HTTPS, §2.7)
   - Every setting, with comments, is in `backend/.env.example`
2. Set `.env` permission to **640**.
3. **Company details (B13c, DEC-113):** after the first login, check Super admin > **Settings** (phone, WhatsApp number, emails, address) and add the company's social media page addresses, if any.
4. **Check emails (B11, DEC-105).** After the first login (§2.9), go to Super admin > **Email** (`/admin/email`). It shows the mail settings in use (never the password); click **Send test email**. If it fails, the page shows the mail server's reason: fix the `MAIL_` lines in `.env` and try again. If the email arrives in spam, open cPanel > Email > **Email Deliverability** and repair SPF and DKIM for the domain.

### 2.7 SSL
cPanel > Security > **SSL/TLS Status**: run AutoSSL for the domain and `www`. Then confirm the site forces `https://` (handled in `.htaccess` shipped with the release).

### 2.8 Cron jobs (scheduled tasks)
Cron is how the site runs jobs on its own: the daily Bank of Tanzania rate update (DEC-021) and sending queued emails.

**What Alex needs to do:** nothing to send us. Just open cPanel > Advanced > **Cron Jobs** and add one job:

- Common Settings: **Once Per Five Minutes** (`*/5 * * * *`)
- Command:
  ```
  /opt/cpanel/ea-php85/root/usr/bin/php /home/CPUSER/masaki-app/artisan schedule:run >> /dev/null 2>&1
  ```
  Replace `CPUSER` with your cPanel username. If the PHP path doesn't exist on your server, use `/usr/local/bin/php` instead, or ask the host for "the PHP 8.5 command-line path".
- Leave "Cron Email" empty, or put your email in it for one day to see any errors, then remove it.

What the schedule runs (set in the code, `backend/routes/console.php`; B12, DEC-106):
| Job | When (East Africa Time) |
| --- | --- |
| Record that cron ran (shown on Super admin > Email) | Every run |
| Fetch the TZS/USD rate from the Bank of Tanzania and recalculate converted prices | Daily 09:00; one retry at 12:00 only if the 09:00 try failed |
| Delete agent applications rejected more than 1 month ago, with their photos (DEC-088) | Daily 03:00 |
| Delete saved PDF brochures not downloaded for 30 days (DEC-118) | Daily 03:15 |
| Anonymise enquiries Closed or Converted with no activity for 24 months; delete newsletter sign-ups not confirmed within 30 days (DEC-120) | Daily 03:30 |
| Remove expired password-reset links and failed-email records older than 30 days | Weekly, Sunday 04:00 |
| Send queued emails (tried 3 times, about 1, 5 and 15 minutes apart; then listed as failed) | Every run, last |

**Check it works:** within 5 minutes of adding the job, Super admin > **Email** (`/admin/email`) shows **Running** with the time of the last run. If it still says **Not running** after 10 minutes, the PHP path in the command is probably wrong: try the other path above, or ask the host.

**If Cron Jobs is not available on the plan, the site handles it by itself (DEC-106):** it notices that no run has happened in the last 15 minutes and switches to these fallbacks.
- Emails are sent straight after each page, once the page has reached the visitor, so nobody waits for the mail server. Failed ones retry the next time an email is sent or a staff member opens their dashboard.
- The daily clean-up runs when any staff member opens their dashboard, at most once a day.
- Exchange rate: Super admin > **Exchange rate** (`/admin/exchange-rate`) has **"Update now from the Bank of Tanzania"** and a field to type the rate by hand (B8). The site always shows the date of the rate in use.
- **Failed emails** (with or without cron): Super admin > Email lists emails that failed 3 times, with the mail server's reason and **Try again**.

### 2.9 First login and checks
1. **Give the Super admin a password (DEC-082).** The seeded account `admin@masakigreenrealty.co.tz` has no password, because the repository is public.
   - Once emails work (B11): open the login page, choose **Forgot password**, and follow the email sent to admin@.
   - Before emails work: the developer sends the installer a one-time password **privately** (never in Git, chat logs or release notes) together with its hash. In phpMyAdmin > `users` > edit the Super admin row, paste the hash into `password`, save. Log in and **change the password immediately**.
2. Open `https://masakigreenrealty.co.tz/admin/login` and sign in as the Super admin. Agents sign in at `/agent/login` (DEC-083). Add other Admins at Super admin > **Users** (`/admin/users`): each gets an email to set their own password, so never send passwords (DEC-117). The admin home page shows site health (exchange rate, scheduled tasks, failed emails).
3. Run this checklist:
   - [ ] Home, listings, a property page, blog, contact, FAQ and legal pages load over https
   - [ ] View page source of a property page: title, description and price are in the HTML (DEC-031)
   - [ ] Search, filters, comparison and PDF brochure work: on a property page, **Brochure (PDF)** downloads `MGR-XXXX-brochure.pdf` with photos, both prices and the company details (DEC-118). If it fails, check that the PHP extensions gd, mbstring and dom are on (cPanel > Select PHP Version)
   - [ ] Super admin > Email > **Send test email** arrives (§2.6 step 3)
   - [ ] Enquiry form sends an email to the right mailbox (and a confirmation to the visitor) and appears in Admin > **Enquiries** (`/admin/enquiries`); an enquiry on an agent's listing also appears in that agent's **My leads**, without the visitor's phone or email (DEC-104)
   - [ ] Agent application, admin approval, agent listing, admin listing approval all work
   - [ ] Client register / login / logout / password reset work (DEC-033)
   - [ ] Photo and video upload work; files appear under `public_html/uploads/properties/<reference>/` (photos as `-800.webp` and `-1600.webp`)
   - [ ] **Before launch a rate must exist** (both TZS and USD are always shown, DEC-097). Super admin > Exchange rate > "Update now" reads the Bank of Tanzania rate (if it fails, enter a rate by hand and report the error); the rate shows its date; the API's `price.approx` has values
   - [ ] `https://masakigreenrealty.co.tz/sitemap.xml` and `/robots.txt` load; `robots.txt` must **not** say `Disallow: /` on its own (that means `APP_ENV` isn't `production`, and search engines are kept out) and must end with the `Sitemap:` line (DEC-116)
   - [ ] A property page's "View page source" shows its own `<title>`, description and an `application/ld+json` block; share a property link in WhatsApp and check the photo and title appear
   - [ ] After launch: add the site in Google Search Console and submit `https://masakigreenrealty.co.tz/sitemap.xml` (T-011)
   - [ ] `APP_DEBUG` is false (an error page shows no code details)

---

## 3. Updating to a new release

1. **Back up first:** cPanel > Files > **Backup** (home folder + database), or at least phpMyAdmin > Export of the database and a zip of `public_html/uploads`.
2. Upload the new `masaki-app.zip` to a new folder, e.g. `/home/CPUSER/masaki-app-new`, and extract it.
3. Copy the existing `.env` from `masaki-app` into `masaki-app-new`.
4. In phpMyAdmin, import **only** `upgrade-<version>.sql`. A database installed before F24 also needs `upgrade-f24-newsletter.sql` once (newsletter double opt-in), one installed before B13a needs `upgrade-b13a-insights.sql` once (then `insights-drafts.sql`), and one installed before B13b needs `upgrade-b13b-content.sql` once (then `content.sql` and the team photos), in that order; a first installation from the current `schema.sql` doesn't.
5. Rename `masaki-app` to `masaki-app-old`, then `masaki-app-new` to `masaki-app`.
6. Copy the new `public` contents into `public_html`, **without** touching `public_html/uploads`, and redo the two `index.php` path edits if `index.php` was replaced.
7. Clear caches: Super admin > Settings > **"Clear cache"** button (replaces `php artisan optimize:clear`, which needs SSH; built in B13c). Data and uploads are not touched.
8. Run the checklist in 2.9.

## 4. Rolling back

1. Rename `masaki-app` to `masaki-app-broken` and `masaki-app-old` back to `masaki-app`.
2. Restore the database from the backup taken in step 3.1 (phpMyAdmin > Import).
3. Restore the previous `public_html` files (keep `uploads`).

## 5. Backups

| What | How often | How |
| --- | --- | --- |
| Database | Daily if possible, and before every update | Host backups if the plan includes them; otherwise phpMyAdmin Export |
| `public_html/uploads` (photos, videos) | Weekly and before every update | cPanel Backup or zip download |
| `.env` | After any change | Download and store safely; never in Git |

### Restore drill (T-012; before go-live, then every 3 months)
A backup only counts once it has been restored. This drill doesn't touch the live site.
1. **Export:** phpMyAdmin > the site's database > **Export** > Quick > SQL > Go. Save the file. In File Manager, right-click `public_html/uploads` > **Compress** (Zip) and download it.
2. **Make a test database:** cPanel > **MySQL Databases**: create `CPUSER_restore`, add your database user to it with All Privileges.
3. **Restore:** phpMyAdmin > `CPUSER_restore` > **Import** > choose the exported file > Go. It should finish without errors.
4. **Compare:** in both databases, open the SQL tab and run `SELECT COUNT(*) FROM properties; SELECT COUNT(*) FROM enquiries; SELECT COUNT(*) FROM users;`. The numbers must match. The table count on the left must match too.
5. **Photos:** open the uploads zip on your computer and view a few photos from `properties/`.
6. **Clean up:** delete `CPUSER_restore` in MySQL Databases, and delete the zip from the server if you made it there.
7. Write the date and result in TASK_TRACKER (T-012).

To restore for real after a problem (see also §4 Rolling back): import the export into the live database (or a new one and point `.env` `DB_DATABASE` at it), extract the uploads zip into `public_html/uploads`, then check the site.

Rehearsed on 2026-11-27 on the developer's computer: a fresh database and uploads folder restored from the export ran the whole site (34 tables, matching counts, pages, photos, PDF brochure and staff sign-in).

Watch disk space on the cPanel home page: videos are stored on the server (DEC-034) and the Basic plan has a limit.

## 6. Not available on this hosting

- Automated deployment (needs SSH): manual only (DEC-013).
- `php artisan` commands from a terminal: replaced by SQL files, cron and admin buttons.
- Server-side video processing (no FFmpeg): not needed, watermarking dropped (DEC-030).

## 7. Adding a language (later)
The site launches in English only (DEC-063) but is built for more languages (B9, DEC-107). Adding one, e.g. Swahili, is a developer release plus two `.env` settings:
1. **Developer release:** the React interface text (menus, buttons, labels) in the new language, category/amenity/area names, the admin screen to check machine translations, and hreflang tags. Planned as its own section when the owner asks for a language.
2. **Google Cloud Translation key** (DEC-042): a Google Cloud account with billing, the Cloud Translation API switched on, and an API key restricted to that API. Put it in `.env` as `GOOGLE_TRANSLATE_KEY=` on the server only, never in Git or chat.
3. **Switch the language on:** in `.env`, `SITE_LANGUAGES=en,sw`.
4. **Result:** Swahili pages live at `/sw/...` (English addresses don't change). Existing listings are translated by the hourly job (`translations:fill`, 50 per run; without cron, when staff open their dashboard). New or edited listings are translated straight after saving. Until a listing is translated, its English text is shown.

