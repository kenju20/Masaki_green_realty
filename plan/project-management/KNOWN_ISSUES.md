# Known Issues — Masaki Green Realty

Started 2026-11-26 (B1). Problems that are known and accepted for now, with the plan to deal with them.

| # | Issue | Impact | Plan | Since |
| --- | --- | --- | --- | --- |
| K-001 | Backend tested locally on PHP 8.3; the server runs PHP 8.5 | Low: Laravel 13 supports 8.3–8.5 and Composer targets 8.3 | Final check on the cPanel test subdomain before go-live (B20, T-006) | B1 |
| K-002 | Composer prints "ambiguous class resolution" warnings for `league/flysystem-local` and `laravel/pint` while building the class map | None at runtime; `pint` is a dev tool and is not in release builds (`--no-dev`) | Watch on release builds (B20) | B1 |
| K-003 | Public site still uses `#` page addresses | Pages beyond the home page are not indexable yet | F15 (real addresses) and F16 (pre-rendering) in Phase B | Prototype |
| K-004 | USD listing prices may conflict with the 2025 foreign currency regulations | Legal risk | DEC-075: lawyer's advice before Phase C | F7 |
| K-005 | Password-reset and verification emails are sent while the visitor waits; if the mail server is unreachable the request fails with an error page | Low before launch | B11 (SMTP) and B12 (queue with immediate-send fallback) handle sending and failures | B3 |
