# Known Issues — Masaki Green Realty

Started 2026-11-26 (B1). Problems that are known and accepted for now, with the plan to deal with them.

| # | Issue | Impact | Plan | Since |
| --- | --- | --- | --- | --- |
| K-001 | Backend tested locally on PHP 8.3; the server runs PHP 8.5 | Low: Laravel 13 supports 8.3–8.5 and Composer targets 8.3 | Final check on the cPanel test subdomain before go-live (B20, T-006) | B1 |
| K-002 | Composer prints "ambiguous class resolution" warnings for `league/flysystem-local` and `laravel/pint` while building the class map | None at runtime; `pint` is a dev tool and is not in release builds (`--no-dev`) | Watch on release builds (B20) | B1 |
| K-003 | ~~Public site still uses `#` page addresses~~ Fixed: real addresses (F15) and finished pages for every public page (F16). Remaining: listings added through the database after a release have no finished page | Those listings are readable only by engines that run JavaScript | B14 server-made SEO pages for every property (DEC-031) | Prototype |
| K-004 | USD listing prices may conflict with the 2025 foreign currency regulations | Legal risk | DEC-075: lawyer's advice before Phase C | F7 |
| K-005 | Password-reset and verification emails are sent while the visitor waits; if the mail server is unreachable the request fails with an error page | Low before launch | B11 (SMTP) and B12 (queue with immediate-send fallback) handle sending and failures | B3 |
| K-006 | The client password-reset link (`/account/reset-password`) and `/account` show "Page not found" until the React account pages exist | None yet: reset emails are not sent until B11 | F20 adds the pages and their addresses to `SpaController::PAGES` | F15 |
| K-007 | Old preview links with `#/…` open the home page, not the page they pointed to | Low: only preview links shared before launch | Owner chose not to redirect them (DEC-084) | F15 |
