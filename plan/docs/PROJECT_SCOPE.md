# Project Scope — Masaki Green Realty Website

Status: updated 2026-11-25 (late night) with DEC-047 to DEC-062. Built from Alex's decisions (DEC-001 to DEC-041 in project-management/DECISIONS.md), the draft Requirements v1.1, and the hosting report (docs/HOSTING.md).
Nothing listed under "Undecided" or "Suggested, not approved" is in scope until Alex confirms it.

## 1. In scope (confirmed)

| Area | What is included | Source |
| --- | --- | --- |
| Public pages | Home, About (profile with team bios), Services, Property listings, Property detail, Contact, FAQ, Insights/Blog, Privacy, Terms, Cookies | Req §5, DEC-012, DEC-024 |
| Property discovery | Advanced search and filters, sorting, pagination, comparison, similar properties, sharing, print-friendly view, saved and recently viewed | DEC-008, DEC-009, Req §6.7–6.10 |
| PDF brochures | Generated from the property record | DEC-010 |
| Property data | 9 categories, For Sale / For Rent, 5 availability statuses, amenities, location, SEO fields | Req §6 |
| Currency | TZS and USD; agent's entered price is official; automatic converted price shown as approx. using the Bank of Tanzania rate | DEC-007, DEC-020, DEC-021 |
| Agents | Apply to join, admin approves; agent dashboard for own listings and leads; admin controls which agent details show | DEC-014, DEC-019 |
| Listing approval | Every listing needs admin approval before going live | DEC-023 |
| Roles | Super admin (admin users, settings, deletions), Admin (agents, listings, leads, content), Agent, Client account, public visitor | DEC-015, DEC-016, DEC-028 |
| Client accounts | Basic only: register, log in, log out, reset password, edit profile | DEC-016, DEC-033 |
| Property media | Photos and videos uploaded and stored on the cPanel hosting | DEC-034 |
| Enquiries / leads | Property and general enquiry forms, enquiry dashboard, statuses, internal notes, email notifications; admin sees all leads | DEC-011, DEC-017, Req §8 |
| Contact channels | Phone, six company email addresses with routing, WhatsApp click-to-chat on the company number | Req §11, DEC-036, DEC-038 |
| Price display | Per-listing option set by agent or admin (Fixed, Negotiable, Slightly negotiable, more can be added) | DEC-039 |
| Languages | English at launch; built multilingual so languages can be added later | DEC-040, DEC-063 |
| Search locations | Dar es Salaam areas first; admin adds more | DEC-064 |
| Agent applications | Basic details only, no document uploads | DEC-041 |
| Audience | Tanzanian and international buyers and tenants (USA, Europe, Australia, Canada, China and others) | DEC-061 |
| Newsletter | Sign-up on home and footer, stored subscribers with consent and unsubscribe | DEC-052 |
| Extra services | Property consultation, legal inputs, joint ventures and partnerships, sales and marketing opportunities (no mortgage and financing) | DEC-056, DEC-072 |
| Legal pages | Privacy and Terms drafted under Tanzanian law (PDPA 2022) | DEC-055 |
| FAQ | Tanzania's most asked questions plus a section for foreigners | DEC-048 |
| Admin panel | Properties, categories, amenities, media, enquiries, blog, pages, testimonials (genuine only), SEO settings, users, activity log | Req §12 |
| SEO | Friendly URLs, sitemap, robots.txt, canonical, structured data, SEO checklist and completeness indicator, pre-rendered React pages, server-side SEO HTML for every property page | Req §10, DEC-027, DEC-031 |
| Analytics | GA4, Google Search Console, Bing Webmaster Tools (after cookie consent) | Req §10.3 |
| Technology | React frontend (existing, improved), Laravel backend, MariaDB 10.11 | DEC-025, DEC-026 |
| Deployment | Manual cPanel upload with vendor folder and .sql files (schema + seed) | DEC-013, DEC-022 |
| Security | Hashed passwords, permission checks, validation, CSRF, safe uploads, backups | Req §13 |
| Brand assets | Logo set (colour, reversed, white, icon, favicons, social images, SVG) and six company email addresses with routing | DEC-036, DEC-037, DEC-060 (logo set approved) |

## 2. Out of scope (confirmed)

| Item | Why | Source |
| --- | --- | --- |
| Watermarking of photos and videos | Alex dropped it | DEC-030 |
| Payments and payment gateways | Not approved | Req §18 |
| Property owners or the public submitting listings | Only approved agents and admins list | Req §18, DEC-014 |
| Commission tracking for agents | Not approved | Req §18 |
| Mobile apps | Not approved | Req §18 |
| Automated deployment (Git/SSH/CI) | Hosting has no SSH | DEC-013, docs/HOSTING.md |
| Maps and map links | Alex dropped them; address shown as text | DEC-032, DEC-053 |
| Client extras: saved searches, email alerts, enquiry history | Client accounts kept basic | DEC-033 |

## 3. Hosting limits and risks (need a decision or a check)

| Item | Problem | Proposed handling |
| --- | --- | --- |
| Cron jobs | Needed for the daily Bank of Tanzania rate update and queued emails | Setup and fallback buttons in docs/DEPLOYMENT.md §2.8 |
| Bank of Tanzania rate feed | Not yet verified that BoT offers a machine-readable feed | Check during build; fallback: read BoT's published rate, or admin enters the rate manually |
| PHP extensions (unknown) | Laravel and PDF brochures need e.g. pdo_mysql, mbstring, openssl, fileinfo, gd | Check cPanel > Select PHP Version |
| Disk space and file limits (Basic plan) | Videos are stored on the server (DEC-034) and may exceed limits | Compress images on upload, cap video size, watch disk usage |
| Foreign currency regulations (legal) | GN 198 of 2025 requires prices in Tanzania to be quoted, advertised and paid in TZS unless exempt; the plan allows USD listing prices | Interim: keep the plan (DEC-075). Owner to get a Tanzanian lawyer's advice before Phase C (B8, F18, F19) and before launch Resolved 2026-11-26: the lawyer gave the go-ahead (DEC-095). |
| No artisan from a terminal | Migrations, storage link and cache commands can't be typed in | Ship .sql files, uploads saved in public_html/uploads, admin "Clear cache" button; scheduled jobs run through cPanel cron (docs/DEPLOYMENT.md) |

## 4. Undecided (Alex to confirm)

| Item | Ref |
| --- | --- |
| Currency display: header switcher, or both prices side by side | PND-010 |
| Agent details: set per agent or site-wide; show company number when hidden | DEC-019 follow-up |
| Legal name with "Limited" on legal pages | Conflict 3 |
| Task status list (5 or 9 statuses) | Conflict 7 |
| Developer quote in KES | Conflict 9 |

## 5. Suggested, not approved (not in any file or decision)

Category and location landing pages; book-a-viewing with date picker; per-listing view stats for agents; messages between agents and admin; reports by month, agent and area; two-factor login for admins; agent code of conduct and terms page.

## 6. Not mentioned anywhere (worth deciding)

- Privacy compliance with Tanzania's Personal Data Protection Act (2022) for client accounts and leads.
- Backup schedule and who restores (host backups vs our own).
- Who writes and supplies content: property photos, blog articles, service texts.
