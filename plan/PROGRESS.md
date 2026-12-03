# Progress — Masaki Green Realty build

Live status of the build. Updated in every section's pull request (DEC-068).
Order: plan/docs/BUILD_PLAN.md. Approver: Kennedy Karanja on the owner's behalf (DEC-066).
Status values: planned · in progress · in review · done.

## Now
| Item | Value |
| --- | --- |
| Phase | E — Content, SEO, dashboards, release (Phases A–D done) |
| Section | B22 Listing videos, upload progress, card photo carousel (Phase F) |
| Status | done (merged, PR #58); release v1.1.1 published |
| Next | Release v1.0.0 is published (2026-11-27). Next: the staging install (T-013) and go-live (T-014), following plan/docs/GO_LIVE.md. B21 typed locations on listings (DEC-124) is merged (PR #55, version 1.1.0). B22 listing videos, upload progress, card photo carousel (DEC-125) is merged (PR #58) and published as release v1.1.1. Next for B22: install it on the live site following plan/docs/updates/1.1.1-listing-media.md (backup first, no SQL) |
| Last updated | 2026-12-03 |

## Sections
| Phase | Section | Status | Branch / PR | Notes |
| --- | --- | --- | --- | --- |
| A | F1 Logo set | done (merged 2026-11-26) | section/a-f1-logo-set, PR #2 | DEC-060, DEC-067 |
| A | F2 Footer | done (merged 2026-11-26) | section/a-f2-footer, PR #3 | DEC-057. 5 new service links open the Services page top until F5 adds their sections |
| A | F3 Remove Google Maps links | done (merged 2026-11-26) | section/a-f3-remove-map-links, PR #4 | DEC-053, DEC-032, DEC-069 (map-like pictures replaced by address cards) |
| A | F4 Modern hero | done (merged 2026-11-26) | section/a-f4-modern-hero, PR #5 | DEC-058, DEC-070 (same image, new layout, quick links, WebP hero) |
| A | F5 Services page | done (merged 2026-11-26) | section/a-f5-services, PR #7 | DEC-056, DEC-058, DEC-072 (no Mortgage & Financing). Source: plan/source/ profile (DEC-071) |
| A | F6 Team section | done (merged 2026-11-26) | section/a-f6-team, PR #8 | DEC-043 to DEC-046, DEC-073, DEC-074 |
| A | F7 FAQ rewrite | done (merged 2026-11-26) | section/a-f7-faq, PR #9 | DEC-048, DEC-061. Legal answers are drafts for a lawyer; payment currency left out (DEC-075) |
| A | F8 Privacy, Terms, Cookies | done (merged 2026-11-26) | section/a-f8-legal-pages, PR #10 | DEC-055, DEC-076, DEC-077. Drafts; lawyer check required; 2 PENDING CONFIRMATION items |
| A | F9 Price wording | done (merged 2026-11-26) | section/a-f9-price-wording, PR #11 | DEC-050; neutral "shown as listed" wording while DEC-075 is open. The converted price itself is F19 |
| A | F10 Photos (WebP) | done (merged 2026-11-26) | section/a-f10-photos, PR #12 | DEC-054, DEC-078. Phone set 3.1 MB (was 8.4 MB) |
| A | F11 Insights / blog | done (merged 2026-11-26) | section/a-f11-insights, PR #13 | DEC-058, DEC-079. Currency sample article hidden until the lawyer answers |
| A | F12 Code warnings | done (merged 2026-11-26) | section/a-f12-lint-warnings, PR #14 | DEC-054. 5 warnings → 0 |
| A | F13 Newsletter placement | done (merged 2026-11-26) | section/a-f13-newsletter, PR #15 | DEC-052. Home section added; stays "coming soon" until F24 |
| A | F14 Contact details + enquiry type | done (merged 2026-11-26) | section/a-f14-enquiry-type, PR #16 | DEC-049, DEC-080. Only info@ shown (legal@ on Privacy only) |
| B | B1 Project setup (Laravel) | done (merged 2026-11-26) | section/b-b1-laravel-setup, PR #17 | DEC-026, DEC-081. Laravel 13 in backend/ |
| B | B2 Database and SQL files | done (merged 2026-11-26) | section/b-b2-database, PR #18 | DEC-022, DEC-082. 32 tables; schema.sql + seed.sql tested on MariaDB 10.11 |
| B | B3 Login, roles and permissions | done (merged 2026-11-26) | section/b-b3-auth-roles, PR #19 | DEC-083. /admin/login, /agent/login, client API, Sanctum |
| B | F15 Real page addresses | done (merged 2026-11-26) | section/b-f15-real-addresses, PR #20 | DEC-047, DEC-084. Laravel serves React; canonical per page; old # links not redirected |
| B | F16 Pre-rendering | done (merged 2026-11-26) | section/b-f16-prerendering, PR #21 | DEC-027, DEC-085. 29 finished pages; no new packages |
| C | B4 Agents | done (merged 2026-11-26) | section/c-b4-agents, PR #22 | DEC-086 (details per agent), DEC-087 (private update link). Admin pages /admin/agents |
| C | B5 Properties and approval | done (merged 2026-11-26) | section/c-b5-properties, PR #23 | DEC-089 to DEC-092. Agent and admin listing pages, approval, lists |
| C | B6 Photos and videos | done (merged 2026-11-26) | section/c-b6-media, PR #24 | DEC-093 (limits), DEC-094 (live changes). 8 real listings imported (DEC-091) |
| C | B7 Search and discovery API | done (merged 2026-11-26) | section/c-b7-search-api, PR #25 | Read-only public API for F17; no decisions needed |
| C | B8 Currency | done (merged 2026-11-26) | section/c-b8-currency, PR #26 | DEC-095 (lawyer go-ahead), DEC-096 (BoT rate, manual fallback) |
| C | F17 Site reads listings from the database | done (merged 2026-11-26) | section/c-f17-listings-api, PR #27 | DEC-098: listings only; articles, FAQ, pages in F26 after B13 |
| C | F18 Price display per listing | done (merged 2026-11-26) | section/c-f18-price-display, PR #28 | DEC-099 (recommended options applied: no Fixed tag on cards; admin list) |
| C | F19 Both prices: TZS and USD | done (merged 2026-11-26) | section/c-f19-both-prices, PR #29 | DEC-100 (full amounts on cards applied); FAQ, Terms and article wording drafts |
| C | F20 Client register and login pages | done (merged 2026-11-26) | section/c-f20-client-accounts, PR #30 | DEC-101; also fixes shared rate-limit counters (B3) |
| C | F21 Become an agent page | done (merged 2026-11-26) | section/c-f21-become-agent, PR #31 | DEC-102 |
| C | F22 Agent details on the property page | done (merged 2026-11-26) | section/c-f22-agent-details, PR #32 | DEC-103. Phase C complete |
| D | B10 Enquiries and leads | done (merged 2026-11-26) | section/d-b10-enquiries, PR #33 | DEC-104 |
| D | B11 Emails | done (merged 2026-11-26) | section/d-b11-emails, PR #34 | DEC-105 |
| D | B12 Scheduled jobs | done (merged 2026-11-26) | section/d-b12-scheduled-jobs, PR #35 | DEC-106 |
| D | B9 Multilingual groundwork | done (merged 2026-11-26) | section/d-b9-multilingual, PR #36 | DEC-107 |
| D | F23 Enquiry forms send to the backend | done (merged 2026-11-26) | section/d-f23-enquiry-forms, PR #37 | DEC-108 |
| D | F24 Newsletter sign-up | done (merged 2026-11-26) | section/d-f24-newsletter, PR #38 | DEC-109. Phase D complete |
| E | B13a Insights management | done (merged 2026-11-26) | section/e-b13a-insights, PR #39 | DEC-110, DEC-111 |
| E | B13b FAQ, legal pages and team | done (merged 2026-11-26) | section/e-b13b-faq-legal-team, PR #40 | DEC-112 |
| E | B13c Site settings | done (merged 2026-11-26) | section/e-b13c-site-settings, PR #41 | DEC-113 |
| E | F26a Content pages from the database | done (merged 2026-11-26) | section/e-f26a-content-from-backend, PR #42 | DEC-114 |
| E | F26b Company details from Settings | done (merged 2026-11-26) | section/e-f26b-company-details, PR #43 | DEC-115 |
| E | B14 SEO | done (merged 2026-11-27) | section/e-b14-seo, PR #44 | DEC-116. Sold/rented not indexed; archived/deleted "gone" (410); robots allows search engines only on the live site |
| E | B15 Dashboards | done (merged 2026-11-27) | section/e-b15-dashboards, PR #45 | DEC-117. Users and Activity log for the Super admin; agents edit their own details |
| E | B16 PDF brochures | done (merged 2026-11-27) | section/e-b16-brochures, PR #46 | DEC-118. dompdf (new package, approved); every listing visitors can open; sold/rented labelled |
| E | B17 API notes | done (merged 2026-11-27) | section/e-b17-api-notes, PR #47 | DEC-119. plan/docs/API.md; plain-words errors; English messages for now |
| E | B18 Security and privacy | done (merged 2026-11-27) | section/e-b18-security, PR #48 | DEC-120. Personal data requests; enquiries anonymised after 24 months; unconfirmed sign-ups deleted after 30 days; content security policy |
| E | B19 Testing | done (merged 2026-11-27) | section/e-b19-testing, PR #49 | DEC-121. Browser tests, GitHub Actions (PHP 8.3 and 8.5, MariaDB), TEST_PLAN.md, server-like rehearsal: 27/27 |
| E | F25 Remove sample content | done (merged 2026-11-27) | section/e-f25-remove-samples, PR #50 | Sample listing data and code removed; release assets 8.6 MB → 2.0 MB; build refuses sample content |
| E | B20 Release | done (merged 2026-11-27) | section/e-b20-release, PR #51 |
| E | B20 follow-up: publish on the website | in review | section/e-b20-release-publish, PR #52 | DEC-123. This workspace can't push tags; the workflow attaches the zip to a Release made on the website | DEC-122. Release zip, install test on PHP 8.5, GitHub Release on tag, GO_LIVE.md, staging address | | See BUILD_PLAN.md | | See BUILD_PLAN.md |
| F | B21 Typed locations on listings | done (merged) | section/f-b21-typed-locations, PR #55 | DEC-124. Spec: plan/docs/LOCATION_PICKER_SPEC.md. §10 answered with the three recommendations. Small update (DEPLOYMENT §3a), version 1.1.0, `upgrade-b21-locations.sql` |
| F | B22 Listing videos, upload progress, card photo carousel | done (merged; release v1.1.1) | section/f-b22-listing-media, PR #58 | DEC-125. Spec: plan/docs/LISTING_MEDIA_SPEC.md. §6 answered by Kennedy: 4 seconds, up to 10 photos, **full release** (version 1.1.1, no SQL). Update notes: plan/docs/updates/1.1.1-listing-media.md |

## Note for the build agent (2026-12-02)
- (2026-12-03) B22 is merged (PR #58) and released as v1.1.1; the note below is kept for the record.
- B22 is approved (DEC-125). Read `plan/docs/LISTING_MEDIA_SPEC.md`, confirm its §6 questions with Alex in your pre-build message, then build. The video bug's cause is already found (spec §1). Live PHP limits checked by Alex (2026-12-02): upload 256M, post 260M, memory 512M, execution 300 s. The live site runs PHP 8.3 by Alex's choice (DEC-126). **Change only what the three fixes need; the site works properly (spec scope rule).** The pull request must list the exact changed files with their server paths, including the rebuilt website files if delivered as a small update, the PHP upload-limit check and the cache step (spec §5). No SQL change.

## Note for the build agent (2026-11-30)
- B21 is built and in review. Its update notes (`plan/docs/updates/1.1.0-b21-typed-locations.md`) list the changed files for the live site. If you change any of those files before B21 is installed, update that list.
- (Earlier) B21 is approved (DEC-124). Read `plan/docs/LOCATION_PICKER_SPEC.md`, confirm its §10 questions with Alex in your pre-build message, then build. The pull request must list the exact changed files with their server paths, include `upgrade-b21-locations.sql`, and give the cache step (DEPLOYMENT §3a).

## Note for the build agent (2026-11-27)
- DEPLOYMENT §2.2, §2.10, §3 and `scripts/release-notes.template.md` corrected: `masaki-app.zip` already contains `masaki-app/`, so it is extracted in `/home/CPUSER`, not inside a pre-made `masaki-app` folder (approved by Alex; see CHANGELOG 2026-11-27). Keep this wording if you touch these files, and if the zip layout ever changes, update both.

## Blockers
- None for B20. Before go-live: everything in plan/docs/GO_LIVE.md, starting with the staging install (T-013). Also: the restore drill on the server (T-012, DEPLOYMENT.md §5). At launch: submit `https://masakigreenrealty.co.tz/sitemap.xml` in Google Search Console (DEPLOYMENT.md §2.9). Before launch: the team publishes the Insights articles it approves (Admin > Insights); until then the Insights page says "Articles coming soon". Before launch: someone must be reading the support@, sales@, rentals@, management@ and info@ mailboxes (enquiries now arrive there). Still useful: the cPanel checks, especially whether Cron Jobs is available (T-002, PND-003). At install: the info@ password goes into `.env` on the server, then Super admin > Email > Send test email (T-010).
- ~~Legal (DEC-075)~~ Resolved: the lawyer gave the go-ahead (DEC-095).
- Later: PND-003 cPanel checks (cron, disk and inode limits, PHP extensions) block B11 and B12.

## Questions for the owner (asked when each section comes up)
1. ~~F5 service names~~ Answered: profile names used; Mortgage & Financing removed (DEC-072). Owner to review the drafted service text in the F5 pull request.
2. ~~F4 hero image~~ Answered: keep the Amber Coast image (DEC-070).
3. ~~F10 WebP method~~ Answered: one-time conversion, no new package (DEC-078).
4. ~~F14 enquiry types~~ Answered: keep the 7 and map them (DEC-080).
5. ~~F6 Mseba bio~~ Answered: fix the three typos (DEC-073).
6. ~~F11 Insights~~ Answered: agent proposed fixes, owner approved (DEC-079).
8. ~~About mission, vision, values~~ Answered: keep the current ones (DEC-074).
9. ~~F8 legal name~~ Answered: Masaki Green Realty Limited (DEC-076).
10. PDPC registration: is Masaki Green Realty Limited registered with the Personal Data Protection Commission? Registration number for the Privacy Policy.
11. Hosting server country: if outside Tanzania, a PDPC permit may be needed for transfers abroad.
12. Confirm the legal@ mailbox exists (DEC-077).
14. ~~Super admin email / extra areas~~ Confirmed by merging B2 (DEC-082).
13. ~~support@ enquiry choice~~ Answered: added (DEC-108).
15. ~~Rejected agent applications retention~~ Answered: 1 month (DEC-088).
16. ~~Lawyer's conditions~~ Answered: always show both TZS and USD prices (DEC-097). Written advice still welcome for the file (T-003).
17. ~~Newsletter sign-ups that are never confirmed~~ Answered: deleted after 30 days (DEC-120).
7. ~~Footer social icons~~ Answered: only icons with a link are shown; the Super admin adds the addresses in Settings (DEC-113).
