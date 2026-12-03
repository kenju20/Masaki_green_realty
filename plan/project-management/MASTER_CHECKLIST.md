# Master Checklist — Masaki Green Realty

Status as of 2026-11-25 (late night). Everything done so far, plus what's left, in one place.
Key: ✅ Done · ⏳ Waiting on Alex · ⬜ Not started · ⛔ Blocked
Details live in the linked docs. Decisions: project-management/DECISIONS.md (DEC-001 to DEC-123). Live build status: plan/PROGRESS.md.
Updated 2026-11-26: Phase A (F1–F14) merged. Phase B (B1–B3, F15, F16) merged. Phase C (B4–B8, F17–F22) merged. Phase D merged. Phase E: B13a–c, F26a, F26b, B14–B19 and F25 merged; B20 in review.

---

## Waiting on Alex (short list)

1. **cPanel checks** (PND-003): Cron Jobs available? disk and inode limits, PHP extensions.
2. **Currency display** (PND-010): header switcher, or both prices side by side.
3. **Agent details** (DEC-019): per agent or site-wide; show the company number when an agent's is hidden?
4. ~~Legal name~~ ✅ Masaki Green Realty Limited on legal pages (DEC-076).
5. **Rule for sold, rented or archived property pages:** keep, redirect or remove.
6. **Google Translate:** confirm the method (translate on save, admin edits) and set up a Google Cloud account with billing.
7. **Team photos (optional):** sharper photo of Ms. Massawe; plain-background photo of Mr. Mseba.
8. **Email password:** change it and use a different one per mailbox (it was shared in chat).
9. ~~Go-ahead to start building~~ ✅ Given 2026-11-26 by Kennedy (DEC-066). Phases A–D, B13a–c, F26a, F26b, B14–B19 and F25 merged; B20 in review.
10. ~~**Lawyer's advice on currency** (DEC-075)~~ ✅ Go-ahead given (DEC-095); written advice to be filed. Still open: a lawyer check of the FAQ legal answers (F7) and legal pages (F8).
11. **Data protection (F8):** PDPC registration number; hosting server country; create the legal@ mailbox.

---

## 1. Planning and decisions

- ✅ Website plan written (online proposal doc, superseded by this plan/ folder); decisions table updated to DEC-041
- ✅ 12 draft PDFs reviewed; conflicts raised with Alex and resolved by decisions
- ✅ Decision register: DEC-001 to DEC-046 recorded, superseded items marked (DEC-007 partly, DEC-018, DEC-029)
- ✅ Changelog kept up to date
- ✅ Scope document: in scope, out of scope, hosting risks, undecided items (docs/PROJECT_SCOPE.md)
- ✅ AI working rules for any agent: AGENTS.md at the repo root (Alex is the only decider; build section by section, DEC-035)
- ✅ Frontend review answered by Alex (DEC-047 to DEC-059); build plan written (docs/BUILD_PLAN.md)
- ✅ Logo set approved (DEC-060); international audience recorded (DEC-061)
- ⏳ Pending decisions: PND-003, PND-010

### Decisions at a glance
| Area | Decided |
| --- | --- |
| Business | Not a marketplace (DEC-006); agents apply and are approved by admin (DEC-014); every listing approved by admin (DEC-023) |
| Roles | Super admin, Admin, Agent, Client (basic account), visitor (DEC-015, 016, 028, 033) |
| Brand | Navy #07274e, green #238411, white (DEC-003 to 005); logo set (DEC-037, approved DEC-060) |
| Property features | Advanced search, comparison, PDF brochures, blog (DEC-008 to 012) |
| Currency | TZS + USD; agent's price official; approx. conversion at the Bank of Tanzania rate (DEC-020, 021) |
| Price display | Per listing: Fixed, Negotiable, Slightly negotiable (DEC-039) |
| Languages | Multilingual (DEC-040); Google Translate (DEC-042) |
| Contact | Six company emails (DEC-036); company WhatsApp, click-to-chat (DEC-038) |
| Tech | React frontend kept (DEC-025); Laravel backend (DEC-026); MariaDB; manual cPanel deploy with SQL files (DEC-022) |
| SEO | Pre-rendered React pages (DEC-027); server-side SEO HTML for property pages (DEC-031) |
| Media | Photos and videos stored on cPanel (DEC-034); no watermarking (DEC-030) |
| Not included | Maps (DEC-032), watermarks, payments, owner submissions, commissions, mobile apps, saved searches and alerts |
| Team | Only Mr. Shabani Mseba Hassani and Ms. Joy Samuel Massawe, original wording, no added titles (DEC-043 to 046) |

## 2. Company profile and content

- ✅ Content source chosen: the final profile with team bios (DEC-024)
- ✅ Team section text: docs/TEAM.md (2 people, original bios)
- ✅ Team photos: assets/team/ (square crops, 800 and 400 px, WebP + JPG)
- ⏳ Optional better photos (see Waiting list #10)
- ✅ Extra services: added to Services (DEC-056); Mortgage & Financing not offered (DEC-072)
- ⏳ Legal name (Waiting list #7)
- ⬜ Draft text: Services (DEC-056), Tanzania FAQ incl. foreigners (DEC-048), Privacy and Terms under Tanzanian law (DEC-055), Cookies: drafted during the build, then Alex reviews
- ⬜ Property photos and the first listings to load
- ⬜ Blog articles

## 3. Brand and contacts

- ✅ Original logo saved: assets/brand/masaki-logo.png
- ✅ Logo set: assets/brand/logo/ (master PNGs, PNG/WebP sizes, SVGs, favicons and app icons, web manifest, social images, PREVIEW.png, README with HTML head tags) and assets/brand/masaki-logo-set.zip
- ✅ Logo set approved (DEC-060)
- ✅ Brand and contacts guide: docs/BRAND_AND_CONTACTS.md (logo rules, colours, phone, address, email routing)
- ✅ Six email addresses recorded with their purposes (DEC-036)
- ✅ Email password kept out of all files; SMTP uses a placeholder in `.env`
- ⏳ Change the email password and use unique passwords (Waiting list #11)

## 4. Hosting and deployment

- ✅ Server details recorded: Basic shared cPanel 138, Apache 2.4.71, MariaDB 10.11.19, PHP 8.5 (docs/HOSTING.md)
- ✅ Confirmed: no SSH, Composer or FFmpeg; deployment designed around that
- ✅ Full manual deployment guide: docs/DEPLOYMENT.md (PHP settings, folders, database import, `.env`, SSL, cron line, fallbacks, first-login checks, updates, rollback, backups)
- ⏳ cPanel checks: cron, disk and inode limits, PHP extensions (Waiting list #4)
- ⬜ Backup schedule agreed and a restore tested
- ⬜ Test install on a subdomain before going live

## 5. Frontend (existing React site)

- ✅ GitHub access given; repo kenju20/Masaki_green_realty
- ✅ Review written: docs/FRONTEND_REVIEW.md (13 must-change items, 8 suggestions)
- ✅ Alex's answers recorded (DEC-047 to DEC-059); changes planned in docs/BUILD_PLAN.md
- ✅ F1 Logo set: merged 2026-11-26 (PR #2, DEC-067)
- ✅ F2 Footer: merged 2026-11-26 (PR #3, DEC-057)
- ✅ F3 Remove Google Maps links: merged 2026-11-26 (PR #4, DEC-053, DEC-069)
- ✅ F4 Modern hero: merged 2026-11-26 (PR #5, DEC-058, DEC-070)
- ✅ F5 Services page: merged 2026-11-26 (PR #7, DEC-056, DEC-072)
- ✅ F6 Team section: merged 2026-11-26 (PR #8, DEC-073, DEC-074)
- ✅ F7 FAQ rewrite: merged 2026-11-26 (PR #9, DEC-048, DEC-075)
- ✅ F8 Privacy, Terms and Cookies: merged 2026-11-26 (PR #10, DEC-055, DEC-076, DEC-077)
- ✅ F9 Price wording: merged 2026-11-26 (PR #11, DEC-050, DEC-075)
- ✅ F10 Photos (WebP): merged 2026-11-26 (PR #12, DEC-054, DEC-078)
- ✅ F11 Insights / blog: merged 2026-11-26 (PR #13, DEC-058, DEC-079)
- ✅ F12 Code warnings: merged 2026-11-26 (PR #14, DEC-054)
- ✅ F13 Newsletter on home page: merged 2026-11-26 (PR #15, DEC-052)
- ✅ F14 Contact details and enquiry type: merged 2026-11-26 (PR #16, DEC-049, DEC-080). Phase A complete
- ✅ F15 Real page addresses: merged 2026-11-26 (PR #20, DEC-047, DEC-084)
- ✅ F16 Pre-rendering: merged 2026-11-26 (PR #21, DEC-027, DEC-085). Phase B complete
- ✅ F17 Site reads listings from the database: merged 2026-11-26 (PR #27, DEC-098)
- ✅ F18 Price display per listing: merged 2026-11-26 (PR #28, DEC-099)
- ✅ F19 Both prices, TZS and USD: merged 2026-11-26 (PR #29, DEC-100)
- ✅ F20 Client accounts: merged 2026-11-26 (PR #30, DEC-101)
- ✅ F21 Become an agent: merged 2026-11-26 (PR #31, DEC-102)
- ✅ F22 Agent details on the property page: merged 2026-11-26 (PR #32, DEC-103). Phase C complete
- ✅ F23 Enquiry forms send to the backend: merged 2026-11-26 (PR #37, DEC-108)
- ✅ F24 Newsletter sign-up: merged 2026-11-26 (PR #38, DEC-109). Phase D complete
- ✅ F26a Insights, FAQ, legal pages and team from the database: merged 2026-11-26 (PR #42, DEC-114)
- ✅ F26b Company details and social icons from Settings: merged 2026-11-26 (PR #43, DEC-115)
- ⬜ Match the pages to the plan: properties, detail, search, About/team, contact, blog
- ⬜ Plan for pre-rendering, language switching, currency display and WhatsApp links
- ✅ Dashboards: Laravel pages (DEC-065)

## 6. Backend (Laravel): see docs/BACKEND_CHECKLIST.md

✅ B1 Project setup: merged (PR #17, DEC-081). ✅ B2 Database and SQL files: merged (PR #18, DEC-082). ✅ B3 Login, roles and permissions: merged (PR #19, DEC-083). ✅ B4 Agents: merged (PR #22, DEC-086 to DEC-088). ✅ B5 Properties and approval: merged (PR #23, DEC-089 to DEC-092). ✅ B6 Photos and videos: merged (PR #24, DEC-093, DEC-094). ✅ B7 Search and discovery API: merged (PR #25). ✅ B8 Currency: merged (PR #26, DEC-095 to DEC-097). ✅ B10 Enquiries and leads: merged (PR #33, DEC-104). ✅ B11 Emails: merged (PR #34, DEC-105). ✅ B12 Scheduled jobs: merged (PR #35, DEC-106). ✅ B9 Multilingual groundwork: merged (PR #36, DEC-107). ✅ B13a Insights management: merged (PR #39, DEC-111). ✅ B13b FAQ, legal pages and team: merged (PR #40, DEC-112). ✅ B13c Site settings: merged (PR #41, DEC-113). ✅ B14 SEO: merged (PR #44, DEC-116). ✅ B15 Dashboards: merged (PR #45, DEC-117). ✅ B16 PDF brochures: merged (PR #46, DEC-118). ✅ B17 API notes: merged (PR #47, DEC-119). ✅ B18 Security and privacy: merged (PR #48, DEC-120). ✅ B19 Testing: merged (PR #49, DEC-121). ✅ F25 Remove sample content: merged (PR #50). ✅ B20 Release: merged (PR #51, DEC-122). 🔍 B20 follow-up (Release published on GitHub's website): pull request open (DEC-123); then Release v1.0.0, the staging install and go-live (GO_LIVE.md). 🔍 B21 Typed locations on listings: built, PR #55 open (DEC-124; version 1.1.0, small update). ✅ B22 Listing videos, upload progress, card photo carousel: merged (PR #58), release v1.1.1 published (DEC-125; version 1.1.1, full release; plan/docs/updates/1.1.1-listing-media.md). Other sections ⬜ Not started (B13 split into B13a–c, DEC-110). Build one section at a time, reporting to the owner after each.
1 Setup · 2 Database and SQL files · 3 Login and roles · 4 Agents · 5 Properties and approval · 6 Photos and videos · 7 Search API · 8 Currency · 9 Multilingual (Google Translate) · 10 Enquiries · 11 Emails · 12 Scheduled jobs · 13 Content · 14 SEO · 15 Dashboards (Laravel pages, DEC-065) · 16 PDF brochures · 17 API for React · 18 Security and privacy · 19 Testing · 20 Release

## 7. Project documents

| Document | Status |
| --- | --- |
| AGENTS.md (AI rules, repo root) and CLAUDE.md (pointer) | ✅ |
| plan/PROGRESS.md (live build status) | ✅ from 2026-11-26 |
| plan/README.md (index) | ✅ |
| docs/BUILD_PLAN.md | ✅ |
| docs/FRONTEND_REVIEW.md | ✅ answered |
| project-management/DECISIONS.md | ✅ kept current |
| project-management/CHANGELOG.md | ✅ kept current |
| project-management/MASTER_CHECKLIST.md (this file) | ✅ |
| docs/PROJECT_SCOPE.md | ✅ |
| docs/HOSTING.md | ✅ (cron, disk and extensions still unknown) |
| docs/DEPLOYMENT.md | ✅ |
| docs/BRAND_AND_CONTACTS.md | ✅ |
| docs/BACKEND_CHECKLIST.md | ✅ |
| docs/TEAM.md | ✅ |
| README.md (repo) and backend/README.md | ✅ |
| PROJECT_REQUIREMENTS.md v1.2 (updated with DEC-014 to 046) | ⬜ needed before building |
| DATABASE_SCHEMA.md | ✅ written in B2 |
| TASK_TRACKER.md | ✅ started (B1) |
| KNOWN_ISSUES.md | ✅ started (B1) |

## 8. Privacy and legal (DEC-055)

- 🔍 Privacy Policy drafted under the PDPA 2022 (F8); lawyer check required
- ⏳ PDPC registration of Masaki Green Realty Limited (mandatory for entities handling personal data); registration number for the Privacy Policy
- ⏳ Hosting server country; PDPC permit if personal data is stored outside Tanzania
- ⏳ Create the legal@ mailbox (DEC-077)
- ⬜ Tanzania Personal Data Protection Act 2022: consent on forms, data access by role (backend, B18)
- ⬜ Cookie consent before analytics (GA4, Search Console, Bing)
