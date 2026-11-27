# Go-live checklist

Everything that must be done, in order, before and after the live site opens at `https://masakigreenrealty.co.tz` (B20, DEC-122). **The site goes live only with Alex's approval, after a backup** (brief and DEC-066). Tick each line and add the date.

Who: **K** = Kennedy (for the owner), **I** = the installer (whoever has cPanel access), **D** = the developer, **A** = Alex (owner).

## 1. Decisions and accounts (before the test install)

| ✓ | Item | Who | Ref |
| --- | --- | --- | --- |
| ☐ | cPanel checks: Cron Jobs available, disk and inode limits, PHP 8.5 and the extensions in DEPLOYMENT §2.1 | K / I | T-002 |
| ☐ | The mailboxes exist and someone reads them: info@, sales@, rentals@, management@, support@, legal@, admin@ | K | DEC-077, DEC-108, T-004 |
| ☐ | PDPC registration number for the Privacy Policy, and the hosting server's country (a permit may be needed if outside Tanzania) | K | T-004, PROGRESS questions 10–11 |
| ☐ | Lawyer's review of the Privacy Policy, Terms, Cookies page and the payment-currency FAQ answer | K | K-018 |
| ☐ | Cookies page: remove the sentence about "closing the preview notice" (Super admin > Legal pages) | K | K-027 |
| ☐ | The two FAQ answers that mention phone numbers or addresses match Settings | K | K-029 |
| ☐ | Written lawyer's advice on USD prices filed | K | T-003 |

## 2. Test install on staging

| ✓ | Item | Who | Ref |
| --- | --- | --- | --- |
| ☐ | Publish Release **v1.0.0** on GitHub's website (Releases > Draft a new release > tag `v1.0.0` on main > Publish); about 5 minutes later the zip appears on it | K | DEPLOYMENT §1, DEC-123 |
| ☐ | Download `masaki-green-realty-v1.0.0.zip` from that Release (the release workflow has already install-tested it on PHP 8.5) | I | DEPLOYMENT §1 |
| ☐ | Ask the developer for the staging `APP_KEY` (private file) | I / D | DEPLOYMENT §1 |
| ☐ | Install on `staging.masakigreenrealty.co.tz` with its own database and `APP_ENV=staging` | I | DEPLOYMENT §2.10 |
| ☐ | Run the whole manual test, TEST_PLAN §3, on a computer and a phone; send the developer any line that doesn't match | I / K | TEST_PLAN §3 |
| ☐ | On staging: the first real email (Super admin > Email > Send test email), SPF and DKIM valid in Email Deliverability | I | T-010, K-022 |
| ☐ | On staging: Exchange rate > "Update now" reads the Bank of Tanzania rate (if it fails, send the message) | I | K-016 |
| ☐ | On staging: photo upload speed with 10–15 photos is acceptable | I | K-014 |
| ☐ | The developer checks staging from outside (pages, headers, robots says `Disallow: /`) and records the result | D | T-013 |

## 3. Live install

| ✓ | Item | Who | Ref |
| --- | --- | --- | --- |
| ☐ | **Backup** of anything already on the live hosting (old site files, any database) | I | DEPLOYMENT §5 |
| ☐ | **Alex approves going live** (written, e.g. by email or in the pull request) | A | DEC-066 |
| ☐ | Ask the developer for the live `APP_KEY` (private file, different from staging) | I / D | DEPLOYMENT §1 |
| ☐ | Install the same zip on the live domain: DEPLOYMENT §2.1–2.9 with `APP_ENV=production` | I | DEPLOYMENT §2 |
| ☐ | Super admin password through "Forgot password" (or the one-time hash if emails don't work yet) | I / D | DEPLOYMENT §2.9, T-008 |
| ☐ | Cron line added; Super admin > Email shows "Running" within 5 minutes | I | DEPLOYMENT §2.8, K-023 |
| ☐ | A rate exists (both currencies show on every price) | I | DEC-097 |
| ☐ | Super admin > Settings: phone, WhatsApp, emails, address and social links are right | K | DEPLOYMENT §2.6 |
| ☐ | The DEPLOYMENT §2.9 checklist on the live site, including `robots.txt` **without** `Disallow: /` | I | DEPLOYMENT §2.9 |
| ☐ | Restore drill on the server | I | T-012, DEPLOYMENT §5 |

## 4. After opening

| ✓ | Item | Who | Ref |
| --- | --- | --- | --- |
| ☐ | Publish the Insights articles the team approves (Admin > Insights); until then the page says "Articles coming soon" | K | DEC-111 |
| ☐ | Add the other Admins at Super admin > Users (each sets their own password) | K | DEC-117 |
| ☐ | Google Search Console: add the site and submit `/sitemap.xml` | K | T-011 |
| ☐ | Delete the staging subdomain, its folders and its database | I | DEPLOYMENT §2.10 |
| ☐ | Weekly uploads backup and daily database backup running | I | DEPLOYMENT §5 |
| ☐ | Restore drill every 3 months | I | T-012 |
