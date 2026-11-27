# Task Tracker — Masaki Green Realty

Started 2026-11-26 (B1). Small tasks that sit inside a build section or between sections. Section-level status lives in plan/PROGRESS.md; decisions in DECISIONS.md.
Status: open · in progress · done · blocked.

| # | Task | Section | Owner | Status | Notes |
| --- | --- | --- | --- | --- | --- |
| T-001 | Allow Packagist for Composer in Claude's network settings | B1 | Kennedy | done | Unblocked B1 on 2026-11-26 |
| T-002 | cPanel checks: Cron Jobs available, disk/inode limits, PHP extensions | B11, B12 | Kennedy | open | PND-003; list in DEPLOYMENT.md §2.1 |
| T-003 | Lawyer's advice on USD listing prices (GN 198 of 2025) | B8, F18, F19 | Kennedy | done (go-ahead, DEC-095); please share the written advice for the file | DEC-075 |
| T-004 | PDPC registration number; hosting server country; create legal@ mailbox | F8, B18 | Kennedy | open | DEC-077 |
| T-005 | Decide the support@ enquiry choice | F23 | Kennedy | done: added "Help with this website or my account" (DEC-108); make sure someone reads support@ | DEC-080 |
| T-006 | Final test of the backend on PHP 8.5 (test subdomain) | B20 | Developer | open | Since B19/B20 every pull request and the release zip are tested on PHP 8.5 by GitHub; the check on the server itself happens with T-013 |
| T-007 | Confirm the Super admin email and whether to seed more search areas | B2 | Kennedy | done | Confirmed by merging B2 (DEC-082) |
| T-009 | Delete rejected agent applications and photos 1 month after rejection (job), and add this to the Privacy Policy | B12, F21 | Developer | done: Privacy Policy line in F21; `applications:clean` daily in B12 (DEC-106) | DEC-088 |
| T-008 | Send the installer a one-time Super admin password hash privately, if go-live happens before emails work | B20 | Developer | open | DEPLOYMENT.md §2.9 |
| T-010 | Put the info@ mailbox password into `.env` on the server, then Super admin > Email > Send test email; in cPanel > Email Deliverability, make sure SPF and DKIM show as valid | B20 | Kennedy / installer | open | DEC-105; DEPLOYMENT.md §2.6 |
| T-011 | After go-live: add the site to Google Search Console, submit `https://masakigreenrealty.co.tz/sitemap.xml`, and check that `/robots.txt` allows search engines (it only does when `APP_ENV=production`) | B20 | Kennedy / installer | open | DEC-116; DEPLOYMENT.md §2.9 |
| T-012 | Before go-live, and then every 3 months: run the restore drill in DEPLOYMENT.md §5 on the server (export, restore into a test database, compare counts, open photos from the uploads zip, delete the test database) | B20 | Installer / Kennedy | open | DEC-120; rehearsed locally 2026-11-27 |
| T-013 | Staging install of the release zip on `staging.masakigreenrealty.co.tz` (DEPLOYMENT §2.10), the manual test (TEST_PLAN §3), then the developer checks it from outside and records the result | B20 | Installer / Kennedy, then developer | open | DEC-122; GO_LIVE.md §2 |
| T-014 | Go-live: Alex's written approval, backup, live install, checks, as listed in GO_LIVE.md §3–4 | B20 | Alex, Kennedy, installer | open | DEC-122 |
