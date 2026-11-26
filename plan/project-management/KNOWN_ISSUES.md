# Known Issues — Masaki Green Realty

Started 2026-11-26 (B1). Problems that are known and accepted for now, with the plan to deal with them.

| # | Issue | Impact | Plan | Since |
| --- | --- | --- | --- | --- |
| K-001 | Backend tested locally on PHP 8.3; the server runs PHP 8.5 | Low: Laravel 13 supports 8.3–8.5 and Composer targets 8.3 | Final check on the cPanel test subdomain before go-live (B20, T-006) | B1 |
| K-002 | Composer prints "ambiguous class resolution" warnings for `league/flysystem-local` and `laravel/pint` while building the class map | None at runtime; `pint` is a dev tool and is not in release builds (`--no-dev`) | Watch on release builds (B20) | B1 |
| K-003 | Search engines: real addresses (F15) and finished pages (F16) for all public pages, but **property pages** are no longer pre-rendered since F17 (listings come from the database), and the home and Properties listing sections fill in in the browser | Until B14, property details are readable only by engines that run JavaScript (the site isn't live yet) | B14 server-made SEO pages for every property (DEC-031) | Prototype, updated F17 |
| K-004 | ~~USD listing prices may conflict with the 2025 foreign currency regulations~~ Resolved: lawyer's go-ahead (DEC-095) | — | Written advice to be filed (T-003) | F7 |
| K-005 | ~~Password-reset and verification emails are sent while the visitor waits; a mail-server problem shows an error page~~ Fixed in B12: they go through the queued, safe sender | — | Done | B3 |
| K-006 | ~~Client reset link and /account showed "Page not found"~~ Fixed in F20: the account pages exist | — | Done | F15 |
| K-007 | Old preview links with `#/…` open the home page, not the page they pointed to | Low: only preview links shared before launch | Owner chose not to redirect them (DEC-084) | F15 |
| K-008 | ~~The "update my application" link opened "Page not found"~~ Fixed in F21: the update page exists | — | Done | B4 |
| K-009 | ~~Agent photos are stored as uploaded~~ Fixed in B6: resized to WebP 400 + 800 px at upload | — | Done | B4 |
| K-010 | Rejected agent applications must be deleted after 1 month (DEC-088), but the automatic clean-up doesn't exist yet | Privacy: data kept longer than decided until then (no live site yet) | Clean-up job in B12; Privacy Policy wording in F21 (T-009) | B4 |
| K-011 | ~~Agents and admins aren't emailed when a listing is submitted, approved or sent back~~ Fixed in B11: admin@ is alerted on submission and on changes to live listings; the agent is emailed on approval or send-back | — | Done | B5 |
| K-012 | "Delete listing" (Super admin) hides the listing everywhere but keeps the row in the database (soft delete); no page to restore or purge it yet | Can only be undone in phpMyAdmin | Restore / purge for the Super admin with the dashboard (B15) if needed | B5 |
| K-013 | The imported real listings fit the database's fields: development ranges (MGR-0003 "Studio – 3 beds", "41 – 169 m²"; MGR-0004) are kept as highlights, building size left empty; MGR-0007's area "Tabata (Mandera Road)" is filed under Tabata (the road is in its text); the developer-render note is each photo's caption | Small wording differences from the current site | Admin can edit the text; F17 shows the database version | B6 |
| K-014 | Photo resizing runs while the uploader waits (about 0.15 s per photo here); 15 large photos at once may take several seconds on shared hosting | Slower uploads | Watch on the test subdomain (B20); upload fewer at a time if needed | B6 |
| K-015 | The Bank of Tanzania has no data feed, so the rate is read from its web page; a page redesign would stop the automatic update | The last good rate stays in use (shown with its date); Super admin sees the error | Manual entry and "Update now"; parser updated if the page changes. The admin page flags a rate older than 7 days | B8 |
| K-016 | The first real fetch from the Bank of Tanzania hasn't run yet (the development workspace can't reach bot.go.tz) | Unknown until tried from the server | "Update now" on the test subdomain in B20 (DEPLOYMENT.md checklist); manual entry meanwhile | B8 |
| K-017 | Removing a property from Compare or Saved reloads the list (brief loading cards) | Cosmetic | Polish later if wanted | F17 |
| K-018 | The payment-currency FAQ answer, the updated Terms "Prices" clause and the Privacy Policy line on agent applications (F21) are drafts | Legal wording | Include them in the lawyer's check of the FAQ and legal pages before launch | F19, F21 |
| K-019 | ~~All rate limits written as "throttle:N,M" shared one counter per visitor~~ Fixed in F20 (found in the browser test: register + resend + confirm could hit "Too many attempts"); each limit now has its own counter, with a test | — | Done | B3 |
| K-020 | ~~The website forms still prepare a WhatsApp message instead of posting to the backend~~ Fixed in F23: property, contact and services forms send to the backend | — | Done | B10 |
| K-021 | ~~Emails go out while the page saves~~ Fixed in B12: queued and sent by the schedule, or straight after the page when cron isn't running | — | Done | B11 |
| K-022 | The first real email through the company mail server hasn't been sent yet (the development workspace can't reach it) | Unknown until tried from the server | Super admin > Email > Send test email on the test subdomain (DEPLOYMENT.md §2.6) | B11 |
| K-023 | Cron hasn't run on the real server yet, and the PHP command path in the cron line may differ by host | Fallbacks cover it (emails after the page, clean-up from the dashboard, rate button) | After installing, Super admin > Email should show "Running" within 5 minutes (DEPLOYMENT.md §2.8) | B12 |
| K-024 | When a second language is added: category, amenity and area names, and the React interface text, are still English; there's no admin screen yet to edit other-language listing text | None at launch (English only, DEC-063) | Part of adding the first language (DEPLOYMENT.md §7, DEC-107) | B9 |
