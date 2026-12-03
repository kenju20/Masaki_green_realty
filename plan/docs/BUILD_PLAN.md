# Build Plan — Masaki Green Realty (frontend + backend together)

Status: building started 2026-11-26 (owner go-ahead, DEC-066). Live status: plan/PROGRESS.md.
Sources: Alex's answers to docs/FRONTEND_REVIEW.md (DEC-047 to DEC-059), docs/BACKEND_CHECKLIST.md, DECISIONS.md.
Rule (DEC-035): one section at a time. Before each section the agent says what it will build. After it, the agent reports and waits for Alex's go-ahead.

Key: `[ ]` Not started · `[~]` In progress · `[r]` Built, in review (pull request open) · `[x]` Done, tested and merged · **Blocked** = waiting on a decision.
IDs: **F** = frontend item, **B** = backend section in BACKEND_CHECKLIST.md (details per section there). This file sets the build order; it overrides the numbering order in BACKEND_CHECKLIST.md.

---

## Before building (open questions, see DECISIONS.md "Pending")
- ~~**Legal (DEC-075):** foreign currency regulations GN 198 of 2025 vs USD listing prices.~~ Resolved: the lawyer gave the go-ahead (DEC-095). Final price wording, the payment-currency FAQ answer and the hidden currency article follow in F19.
- PND-003 cPanel: cron, disk/inode limits, PHP extensions. Affects B11, B12.
- ~~"Fix insights and blog" (DEC-058)~~ Agent reviewed and proposed fixes; owner approved (DEC-079).

---

## Phase A — Frontend design and content (no backend needed)
Safe to do first; the site stays a static build until Phase B.

- [x] F1 **Logo set** (DEC-060, DEC-067): header logo (transparent/SVG), white footer logo, favicons and app icons, web manifest, social share image. Source: plan/assets/brand/logo/.
- [x] F2 **Footer** (DEC-057): remove the Properties column; one Company column with About, all services (incl. Property Consultation, Joint Ventures), Insights, FAQ, Contact. Social media icons shown with **no links** for now.
- [x] F3 **Remove Google Maps links** on property and contact pages (DEC-053). Address stays as text. The map-like pictures are replaced by plain address cards (DEC-069).
- [x] F4 **Modern hero** on the home page (DEC-058): same Amber Coast image kept (DEC-070), new layout, brand colours, fast on mobile.
- [x] F5 **Services page** modernised (DEC-056, DEC-058, DEC-072). Core services: Property Sales, Rentals, Management, Investment & Advisory (text unchanged). Advisory & opportunities from the final profile (plan/source/, DEC-071): Property Consultation, Legal Inputs, Joint Ventures & Partnerships, Sales & Marketing Opportunities. No Mortgage & Financing (DEC-072). Text reworded from the profile only; owner reviews in the pull request.
- [x] F6 **Team section** on About (DEC-043 to 046, DEC-073, DEC-074): Mr. Shabani Mseba Hassani and Ms. Joy Samuel Massawe, original bios from plan/docs/TEAM.md, photos from plan/assets/team/web/.
- [x] F7 **FAQ rewrite** (DEC-048): questions most asked in Tanzania, plus a section for foreign buyers and tenants (e.g. who can own land, leases and derivative rights through TIC, title deeds, paying in USD/TZS, viewing from abroad, residence and work permits as general info only). Draft; Alex reviews; legal points flagged for a lawyer check. Payment currency left out until the lawyer answers (DEC-075).
- [x] F8 **Privacy Policy and Terms** drafted for Tanzanian law, incl. the Personal Data Protection Act 2022; Cookies page updated (DEC-055). Drafts; lawyer check advised. Legal name Masaki Green Realty Limited (DEC-076); data requests to legal@ (DEC-077); PDPC registration and server location marked PENDING CONFIRMATION.
- [x] F9 **Price wording**: remove "never converted" text from FAQ, filters, compare and terms (DEC-050). The converted price itself arrives in Phase C. Neutral "shown as listed" wording used while DEC-075 is open.
- [x] F10 **Photos** (DEC-054): WebP versions in several sizes, lazy loading kept; target well under 8.4 MB total. Method: one-time conversion, scripts/photos_to_webp.py (DEC-078).
- [x] F11 **Insights / blog** fixes and modern layout (DEC-058). Sample articles stay labelled until real ones exist. Branded covers, scrolling category row, share icons, all-services CTA; currency sample article hidden (DEC-079).
- [x] F12 **Code warnings**: fix the 3 lint warnings (DEC-054). Lint showed 5 (newer oxlint); now 0.
- [x] F13 **Newsletter** stays on home and footer (DEC-052); form wired to the backend in Phase D. Home section added (was footer only); privacy line under both forms.
- [x] F14 **Contact details**: show only info@ (DEC-049); the contact form gets a "What is this about?" choice (Sales, Rentals, Management, Support, General) used for routing in Phase D. Option B: 7 visitor-friendly choices kept and mapped to mailboxes (DEC-080).

## Phase B — Backend foundation + indexable addresses
- [x] B1 Project setup (Laravel 13 in `backend/`, `.env.example`, public_html layout, logging, README; DEC-081).
- [x] B2 Database and SQL files (32 tables incl. `newsletter_subscribers`; `price_display_options` incl. From and Price on request; schema.sql + seed.sql; DEC-082).
- [x] B3 Login, roles and permissions (Super admin, Admin, Agent, Client; /admin/login and /agent/login; client API; DEC-083).
- [x] F15 **Real page addresses** (DEC-047): replace `#` routes with normal URLs; Apache rewrite to the app; Laravel serves the React app. Per-page canonical; unknown addresses 404; `npm run build:release` (DEC-084).
- [x] F16 **Pre-rendering** of public React pages (DEC-027) in the release build. All public pages, properties and articles; React server rendering, no new packages (DEC-085).

## Phase C — Listings, agents and clients
- [x] B4 Agents (application, review, approval, suspend, public profile; DEC-086, DEC-087).
- [x] B5 Properties and approval. **Slug and URL created from the property details at upload** (category, bedrooms, area, reference), kept stable after publishing (DEC-047).
- [x] B6 Photos and videos (GD resize, WebP, size caps; DEC-093, DEC-094). Also imports the 8 real listings MGR-0001 to MGR-0008 with their photos (DEC-091), and resizes agent photos (K-009).
- [x] B7 Search and discovery API (`/api/properties`, compare, filters).
- [x] B8 Currency (Bank of Tanzania rate, approx. price, manual fallback; DEC-095, DEC-096).
- [x] F17 Frontend reads **listings** from the API (DEC-025, DEC-098): home, Properties, property page, Compare, Saved, recently viewed. Sample listings and the preview banner gone. Articles, FAQ and pages moved to F26.
- [x] F18 **Price display per listing** (DEC-051, DEC-099): Fixed, Negotiable, Slightly negotiable, optional From and Price on request, chosen by agent, admin or super admin; admin-managed list (Lists > Price display).
- [x] F19 **Approx. converted price** shown with the rate date (DEC-100) (DEC-050); USD shown clearly for international visitors (DEC-061). Data ready since B8 (`price.approx`, `/api/exchange-rate`). Also: payment-currency FAQ answer, unhide the currency article (DEC-079), final price wording (DEC-095). **Both TZS and USD always shown** (DEC-097).
- [x] F20 **Client register and login** pages (DEC-033, DEC-101): /account pages, header sign-in icon.
- [x] F21 **Become an agent** application page (DEC-014, DEC-041, DEC-102). Backend ready since B4 (`/api/agent-applications`, update page `/become-an-agent/update/{id}`, DEC-087).
- [x] F22 Agent details on the property page, as admin allows (DEC-019, DEC-103). Backend ready since B4 (`/api/agents/{slug}`, DEC-086).

## Phase D — Enquiries, emails, languages, newsletter
- [x] B10 Enquiries and leads; routing by the visitor's chosen type (DEC-049, DEC-104). API `POST /api/enquiries` for F23; admin Enquiries and agent My leads pages.
- [x] B11 Emails (SMTP via info@; templates) (DEC-105). Branded emails for leads, agent copies, visitor confirmation, applications, listings; Super admin test-email page.
- [x] B12 Scheduled jobs (rate update, email queue, clean-up incl. rejected agent applications after 1 month, DEC-088) + fallbacks (DEC-106).
- [x] B9 Multilingual groundwork (DEC-040, DEC-063, DEC-107): English at launch; translation tables and Google Translate ready for later languages. Language switcher hidden until a second language is added.
- [x] F23 Enquiry and contact forms send to the backend (DEC-011, DEC-108); WhatsApp stays as click-to-chat (DEC-038).
- [x] F24 Newsletter sign-up stored with consent and unsubscribe (DEC-052, DEC-109). Double opt-in; Super admin list and CSV.

## Phase E — Content, SEO, dashboards, release
- [x] B13a Insights management (DEC-110, DEC-111): drafts, preview, publish, schedule, archive, categories, tags, covers, SEO fields; API for F26; the 6 current articles imported as drafts.
- [x] B13b FAQ, legal pages and team (DEC-110, DEC-112; adds the FAQ tables; current text imported word for word).
- [x] B13c Site settings: contacts and social links (Super admin; DEC-110, DEC-113), plus the Clear cache button.
- [x] F26a **Insights, FAQ, legal pages and team** read from the backend (DEC-098, DEC-114).
- [x] F26b **Company details and social icons** read from the backend across the site (DEC-113, DEC-114, DEC-115).
- [x] B14 SEO: server-rendered property pages, structured data, share images, `sitemap.xml`, `robots.txt` (DEC-031, DEC-054); also search-engine HTML for Insights articles, FAQ and the legal pages, no longer pre-built since F26a (DEC-114, K-028). Built: Laravel page tags and structured data, readable pages, sold/rented "don't index", archived/deleted "gone" (410) with similar listings, sitemap, robots by environment, advisory checklist (DEC-116).
- [x] B15 Admin and agent dashboards as Laravel pages (DEC-065). Built: admin and agent home pages, Users and Activity log (Super admin), My profile and password, agents edit their own details (DEC-117).
- [x] B16 PDF brochures. Built: server-made PDF with dompdf for every listing visitors can open, saved and reused, in the page language (DEC-118).
- [x] B17 API notes for the frontend. Built: `plan/docs/API.md` checked against the routes, one plain-words error shape (DEC-119).
- [x] B18 Security and privacy (PDPA 2022, consent, rate limits). Built: personal data requests, automatic clean-up, content security policy and headers, uploads folder rules, access sweep test, restore steps (DEC-120).
- [x] B19 Testing. Built: browser tests (desktop and phone), GitHub Actions on PHP 8.3 and 8.5 and MariaDB, TEST_PLAN.md with the manual install test, server-like rehearsal (DEC-121).
- [r] B20 Release: build zip with `vendor` + `.sql`, test install on a subdomain, go live only with Alex's approval after a backup. Built: `scripts/release.sh`, install test from the zip on PHP 8.5, GitHub Release on a version tag, GO_LIVE.md (DEC-122). Still to do after merge: staging install (T-013) and go-live (T-014).
- [x] F25 Remove sample listings, sample articles and the preview banner before launch (review item 13). Done: old built-in listing data (7 sample listings) and unused sample code removed, bundled photos cut from 115 to 11 files, release build fails if sample content returns.

## Phase F — Improvements after release
- [x] B21 **Typed locations on listings** (built 2026-11-30, in review; release 1.1.0) (DEC-124): type-to-search Location field with "Add new" for super admins, admins and agents; duplicate check; agent-added locations reviewed by admin (approve, rename, merge); delivered as a small update. Spec: `plan/docs/LOCATION_PICKER_SPEC.md`. Branch `section/f-b21-typed-locations`.
- [x] B22 **Listing videos, upload progress, card photo carousel** (built 2026-12-03, in review; release 1.1.1, full release) (DEC-125): fix videos not showing on the property page; progress bar and type/size warnings on staff photo and video uploads; photo carousel on listing cards (auto-advance, swipe, arrows). Spec: `plan/docs/LISTING_MEDIA_SPEC.md`. Branch `section/f-b22-listing-media`.
