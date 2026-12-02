# Deployment Guide — Masaki Green Realty

Status: draft, updated 2026-11-26 for B1; extract steps in §2.2, §2.10 and §3 corrected 2026-11-27; §3a small updates added 2026-11-30 (DEC-124) (Laravel 13 app in `backend/`, DEC-081). Folder names in §2.2, §2.4 and §2.6 match the code. Release zip and SQL file names are confirmed in B2 and B20.
Applies to: Basic shared cPanel hosting, PHP 8.3 on the live site (DEC-126; 8.5 also supported), MariaDB 10.11, Apache 2.4. No SSH, no Composer, no FFmpeg (docs/HOSTING.md).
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
| `database/sql/upgrade-<version>.sql` | Changes since the previous release (updates only; process in `backend/database/sql/README.md`). Also in the release's `sql/` folder from 1.1.0 |
| `.env.example` | Settings template, with no real passwords |
| `RELEASE_NOTES.md` | What changed and any special steps |

**Building a release (B20, DEC-122).** Everything above is made by one script and checked automatically:
1. Set the version in `VERSION` (and `package.json`), update `CHANGELOG.md`, merge to `main`.
2. Make the version tag, either way:
   - **On GitHub's website (no Git needed):** the repository > **Releases** > **Draft a new release** > "Choose a tag": type `v1.0.0` and pick "Create new tag: v1.0.0 on publish" > Target: **main** > title "Masaki Green Realty website v1.0.0" > **Publish release**. The page shows no zip at first; it appears about 5 minutes later, and the notes are replaced with the release notes.
   - **With Git:** `git tag v1.0.0 && git push origin v1.0.0`.

   GitHub Actions (`.github/workflows/release.yml`) then:
   - runs `scripts/release.sh`: builds and pre-renders the website, copies the app (no tests, no test data), runs `composer install --no-dev --optimize-autoloader` (PHP 8.3 target, runs on 8.5), exports the one-time data files from a throw-away database, writes the release notes, **stops if anything secret or development-only is inside** (`.env`, an app key, passwords, logs, tests, test accounts, dev packages), and zips it all as `masaki-green-realty-v<version>.zip` with a `.sha256` checksum;
   - install-tests the zip on PHP 8.5 and 8.3 with MariaDB 10.11 (`scripts/release-install-test.sh`): the cPanel layout, the database from the zip's `.sql` files, live settings, then the pages, listings, photos, brochure, robots, sitemap, security headers and a Super admin sign-in;
   - attaches the zip and checksum to the **GitHub Release** "v<version>" (creating it if the tag was pushed with Git), only if every check passed. If a check fails, the Release has no zip: tell the developer.
3. Download the zip from the repository's **Releases** page and check the checksum if you like (`sha256sum -c`). Pull requests build and install-test the zip too, without publishing it.

To build by hand on a development computer: `npm ci`, `composer install` in `backend/`, then `npm run release` (needs a throw-away local database, `RELEASE_DB`, default `mgr_release`). The zip lands in `build/`.

**The app key (`APP_KEY`) is never in the zip or the repository.** For each install (staging and live) the developer makes a unique key and gives it to the installer privately (a private file, not Git, a ticket or a shared document). It goes into that install's `.env`. If it is ever exposed, make a new one: everyone gets signed out, nothing else is lost.

---

## 2. First installation

### 2.1 Choose PHP and extensions
1. cPanel > Software > **MultiPHP Manager**: set the domain to **PHP 8.3** (what the live site uses, DEC-126) or 8.5; both are tested.
2. cPanel > Software > **Select PHP Version** > Extensions: make sure these are ticked: `pdo_mysql`, `mysqlnd`, `mbstring`, `openssl`, `fileinfo`, `tokenizer`, `xml`, `ctype`, `curl`, `zip`, `gd`, `intl`, `bcmath`.
3. cPanel > Software > **MultiPHP INI Editor** (domain): set
   - `upload_max_filesize = 256M` and `post_max_size = 260M` (videos are stored on the server, DEC-034; lower these if disk space is tight)
   - `memory_limit = 256M` (photo resizing on upload needs it, B6)
   - `max_file_uploads = 20` or more (agents upload up to 15 photos at a time, B6)
   - `max_execution_time = 120`

### 2.2 Upload the app (outside the public folder)
1. On your computer, unzip the release `masaki-green-realty-v<version>.zip`. Inside it are `masaki-app.zip`, the `sql/` folder and the `uploads/` folder.
2. cPanel > **File Manager** > **Settings** > tick **Show Hidden Files (dotfiles)**. The app has `.htaccess` files (page addresses, HTTPS, and the `uploads` safety rule) that are hidden otherwise.
3. Open your home folder `/home/CPUSER` (not `public_html`). Upload `masaki-app.zip` there and **Extract** it there. Do **not** create a `masaki-app` folder first: the zip already contains the folder `masaki-app/`, so extracting inside a folder of that name gives `masaki-app/masaki-app` and the site won't start. Check: `/home/CPUSER/masaki-app/artisan` and `/home/CPUSER/masaki-app/vendor` exist. Delete the zip afterwards.
4. Copy everything inside `/home/CPUSER/masaki-app/public`, including `.htaccess`, into `/home/CPUSER/public_html`.
5. Edit `/home/CPUSER/public_html/index.php` so its paths point at the app (three lines change: `storage`, `vendor`, `bootstrap`):
   - `if (file_exists($maintenance = __DIR__.'/../masaki-app/storage/framework/maintenance.php')) {`
   - `require __DIR__.'/../masaki-app/vendor/autoload.php';`
   - `$app = require_once __DIR__.'/../masaki-app/bootstrap/app.php';`
6. Leave the line `$app->usePublicPath(__DIR__);` in `index.php` as it is: it makes `public_html` Laravel's public folder (B1). Do not delete it.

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
   - `APP_KEY=` the key the developer gives you privately for this install (unique per install; never in the zip, Git or a shared document)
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
  /opt/cpanel/ea-php83/root/usr/bin/php /home/CPUSER/masaki-app/artisan schedule:run >> /dev/null 2>&1
  ```
  Replace `CPUSER` with your cPanel username. If the PHP path doesn't exist on your server, use `/usr/local/bin/php` instead, or ask the host for "the PHP 8.3 command-line path". Use the same PHP version as the website (8.3 on the live site, DEC-126); a cron line made earlier with `ea-php85` also works.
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

### 2.10 The test install first (staging)
Before the live site, install the same zip once on **`https://staging.masakigreenrealty.co.tz`** (DEC-122), then run the manual test in `plan/docs/TEST_PLAN.md` §3.
1. cPanel > **Domains** (or Subdomains): create `staging.masakigreenrealty.co.tz` with its own folder, e.g. `/home/CPUSER/staging.masakigreenrealty.co.tz`. Make sure SSL covers it (§2.7).
2. Do §2.1 to §2.9 with these differences: the app goes in `/home/CPUSER/masaki-staging` (extract `masaki-app.zip` in `/home/CPUSER` as in §2.2, then rename the new `masaki-app` folder to `masaki-staging` before installing the live site; `index.php` then points at `../masaki-staging/...`), the website files go in the subdomain's folder, and it gets **its own database** (e.g. `CPUSER_staging`) and its own `APP_KEY`.
3. In its `.env`: `APP_ENV=staging` (search engines are kept out: `robots.txt` says `Disallow: /`), `APP_URL` and `UPLOADS_URL` with the staging address, `UPLOADS_PATH` = the subdomain folder + `/uploads`, `SANCTUM_STATEFUL_DOMAINS=staging.masakigreenrealty.co.tz`. Mail settings as for live (emails are real: use your own test addresses).
4. A cron line for staging is optional (the site works without cron, §2.8).
5. When the live site is up and checked, delete the subdomain, its folders and its database.

## 3. Updating to a new release

1. **Back up first:** cPanel > Files > **Backup** (home folder + database), or at least phpMyAdmin > Export of the database and a zip of `public_html/uploads`.
2. Create an empty folder, e.g. `/home/CPUSER/release-new`, upload the new `masaki-app.zip` into it and extract it there. The zip contains its own `masaki-app/` folder, so the result is `/home/CPUSER/release-new/masaki-app`. Move that folder to `/home/CPUSER` and rename it `masaki-app-new` (it can't be extracted straight into `/home/CPUSER`, because the live `masaki-app` is there). Delete the empty `release-new` folder.
3. Copy the existing `.env` from `masaki-app` into `masaki-app-new`.
4. In phpMyAdmin, import **only** `upgrade-<version>.sql`. A database installed before F24 also needs `upgrade-f24-newsletter.sql` once (newsletter double opt-in), one installed before B13a needs `upgrade-b13a-insights.sql` once (then `insights-drafts.sql`), and one installed before B13b needs `upgrade-b13b-content.sql` once (then `content.sql` and the team photos), in that order; a first installation from the current `schema.sql` doesn't. A site installed from release 1.0.0 imports `upgrade-b21-locations.sql` once (release 1.1.0, B21).
5. Rename `masaki-app` to `masaki-app-old`, then `masaki-app-new` to `masaki-app`.
6. Copy the new `public` contents into `public_html`, **without** touching `public_html/uploads`, and redo the two `index.php` path edits if `index.php` was replaced.
7. Clear caches: Super admin > Settings > **"Clear cache"** button (replaces `php artisan optimize:clear`, which needs SSH; built in B13c). Data and uploads are not touched.
8. Run the checklist in 2.9.

## 3a. Small updates (only a few files changed)

For a fix or small feature that changes a few app files and, at most, adds an upgrade `.sql` file (first used for B21, DEC-124). The database, uploaded photos and `.env` stay as they are. The build agent's pull request lists **every changed file with its place on the server** (e.g. `masaki-app/app/Support/PropertyInput.php`, `public_html/js/staff.js`) and says whether `vendor` or the React website build changed; if either did, use §3 instead.

1. **Back up first** (as in §3 step 1).
2. In cPanel > **File Manager**, upload each listed file to its listed folder, replacing the old one. Keep a copy of each old file (download it, or rename it to `name.old`) until the checks pass.
3. If the update has an `upgrade-<name>.sql` file: phpMyAdmin > the site's database > **Import** that file once.
4. **Clear caches:** in File Manager delete the files in `masaki-app/bootstrap/cache/` that end in `.php` (Laravel rebuilds them; keep the folder and its `.gitignore`), then Super admin > Settings > **Clear cache**.
5. Do the short checks listed in the pull request, then the most relevant items of §2.9.
6. Rolling back: put the old files back, delete `bootstrap/cache/*.php` again, and restore the database backup only if the SQL step went wrong.

The change is also included in the next full release zip (with its `upgrade-…sql`), so a later §3 update stays consistent.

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

