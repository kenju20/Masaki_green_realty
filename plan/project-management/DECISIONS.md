# Decision Register — Masaki Green Realty

Records approved project decisions so agreed requirements are not changed by accident.
Alex is the only person who can approve a decision. Recommendations are not decisions.

Rules (from the original register):
1. Only explicitly approved decisions are marked Approved.
2. New decisions get a new unique ID.
3. Changed decisions keep their history: mark the old one Superseded (or Partly superseded) and name the replacement.
4. Record the reason for significant decisions.
5. Update affected documentation after approval (PROJECT_REQUIREMENTS.md, README.md, AGENTS.md, CHANGELOG.md).

## Approved decisions

| ID | Decision | Status | Date | Notes |
| --- | --- | --- | --- | --- |
| DEC-001 | Company name: Masaki Green Realty | Approved | 2026-11-17 | Official business name. Whether "Limited" is added on legal pages is still open |
| DEC-002 | Domain: masakigreenrealty.co.tz | Approved | 2026-11-17 | |
| DEC-003 | Primary colour: navy #07274e | Approved | 2026-11-17 | Header, footer, headings |
| DEC-004 | Secondary colour: green #238411 | Approved | 2026-11-17 | Buttons, highlights |
| DEC-005 | Supporting colour: white #FFFFFF | Approved | 2026-11-17 | Backgrounds |
| DEC-006 | Website serves company-managed or authorized properties; not an open marketplace | Approved | 2026-11-17 | Agents now allowed under admin control, see DEC-014 |
| DEC-007 | Property currencies TZS and USD; preserve original currency | Partly superseded by DEC-020 / DEC-021 | 2026-11-17 | TZS + USD support and the original price stay. The "no automatic conversion" rule is replaced |
| DEC-008 | Advanced property search | Approved | 2026-11-17 | Multiple filters |
| DEC-009 | Property comparison | Approved | 2026-11-17 | Must distinguish currencies |
| DEC-010 | Property PDF brochures | Approved | 2026-11-17 | Generated from property records |
| DEC-011 | Enquiry management through dashboard and notifications | Approved | 2026-11-17 | Email and WhatsApp |
| DEC-012 | Insights/Blog section | Approved | 2026-11-17 | Article management and SEO |
| DEC-013 | Manual and automated deployment approaches | Approved | 2026-11-17 | Automated deployment not possible on current hosting (no SSH); manual only for now |
| DEC-014 | Agents apply to join; only agents approved by admin can list properties | Approved | 2026-11-24 | Supersedes Requirements §18 and README §15 exclusion of third-party agent registration and agent dashboards |
| DEC-015 | Admin roles: Super admin and Admin | Approved | 2026-11-24 | Permission split set by DEC-028 |
| DEC-016 | Clients/visitors can create accounts | Approved (narrowed by DEC-033) | 2026-11-24 | Supersedes Requirements §6.10 and §18 "no customer accounts" |
| DEC-017 | Admin can see all leads (enquiries) | Approved | 2026-11-24 | Agents see leads on their own listings |
| DEC-018 | All property photos and videos are watermarked | Superseded by DEC-030 | 2026-11-24 | Video part replaced by DEC-029, then all watermarking dropped by DEC-030 |
| DEC-019 | Admin controls which agent details (e.g. phone number) show on the website | Approved | 2026-11-24 | Per-agent vs site-wide still open; agent detail settings table in DB |
| DEC-020 | Automatic currency conversion: prices update by the TZS vs USD rate | Approved | 2026-11-24 | Supersedes the no-conversion part of DEC-007 and Requirements §6.4 |
| DEC-021 | Exchange rate source: Bank of Tanzania (best available). The agent's entered price and currency stay official; converted price shown as "approx." with the rate date | Approved | 2026-11-25 | Completes DEC-020 |
| DEC-022 | Backend in PHP; must deploy manually to cPanel with complete SQL files (schema + seed data) | Approved | 2026-11-25 | Framework set by DEC-026 |
| DEC-023 | Every property listing needs admin approval before it goes live | Approved | 2026-11-25 | Draft → Pending review → Published |
| DEC-024 | Company profile: the version with team bios (Masaki_Green_Realty_profile_Final) is the source for About and Team | Approved | 2026-11-25 | Supersedes COMPANY_PROFILE.pdf as the content source and the Requirements §5.2 limit on team content |
| DEC-025 | The existing React frontend is the real website, to be improved, not replaced | Approved | 2026-11-25 | Supersedes the Requirements §14 Blade frontend proposal and the "demo only" prototype brief |
| DEC-026 | Backend framework: Laravel, deployed manually to cPanel | Approved | 2026-11-25 | Server has PHP 8.5. Manual release must include the vendor folder (built locally), since the server has no Composer |
| DEC-027 | Pre-render React pages (at least property, listing, blog and service pages) so search engines can index them | Approved | 2026-11-25 | Resolves PND-008 |
| DEC-028 | Only Super admin manages admin users, site settings and deletions; Admin handles everything else (agents, listings, leads, content) | Approved | 2026-11-25 | Resolves the permission split in PND-004 |
| DEC-029 | Videos are not watermarked; only photos are | Superseded by DEC-030 | 2026-11-25 | Replaced the video part of DEC-018 (hosting has no FFmpeg). Closed PND-011 |
| DEC-030 | No watermarking on photos or videos | Approved | 2026-11-25 | Replaces DEC-018 and DEC-029 |
| DEC-031 | Laravel outputs each property page's SEO HTML (title, meta, main details, price, structured data); React takes over in the browser | Approved | 2026-11-25 | Makes listings approved after a release indexable. Extends DEC-027 |
| DEC-032 | No maps on the website | Approved | 2026-11-25 | Supersedes map items in Req §5.5, §6.3, §11. Address shown as text. Closes PND-006 |
| DEC-033 | Client accounts are basic: register, log in, log out, reset password, edit profile | Approved | 2026-11-25 | Narrows DEC-016. No saved searches, alerts or enquiry history. Favourites stay in the browser |
| DEC-034 | Property videos are uploaded and stored on the cPanel hosting | Approved | 2026-11-25 | Watch Basic plan disk limits; set an upload size limit |
| DEC-035 | Working rule: build section by section and tell Alex what is being done at each step | Approved | 2026-11-25 | Recorded in AGENTS.md (repo root) |
| DEC-036 | Company email addresses created: info@, sales@, rentals@, management@, support@, admin@ (masakigreenrealty.co.tz), each with the purpose in docs/BRAND_AND_CONTACTS.md | Approved (legal@ added by DEC-077) | 2026-11-25 | Replaces the "proposed, not active" list in Req §3.1 and adds admin@. Website routing proposed in the same doc. Passwords never stored in docs |
| DEC-037 | Website logo set made from the supplied logo (Alex's request): transparent colour, reversed (navy header), all-white (footer), icon mark, favicons/app icons + web manifest, social images, traced SVGs. Files in assets/brand/logo/ (README.md lists each file and the HTML tags) | Made, awaiting Alex's review | 2026-11-25 | Replaces the "ask Alex for transparent/white versions, don't make our own" note in BRAND_AND_CONTACTS.md. SVG is a trace (tree shading flattened) |
| DEC-038 | WhatsApp: one company WhatsApp number (+255 657 633 698, from the company profile) used for click-to-chat across the site; no automated WhatsApp notifications | Approved | 2026-11-25 | Closes PND-005. Agents do not get their own WhatsApp links unless Alex decides otherwise |
| DEC-039 | Price display is set per listing by the agent or admin, from options such as Fixed, Negotiable, Slightly negotiable | Approved | 2026-11-25 | Closes PND-001. Options kept in an admin-managed list so more can be added. Whether "Price on request" is one of them is open |
| DEC-040 | The site is multilingual, built so languages can be added | Approved | 2026-11-25 | Closes PND-009. Read as English + Swahili at launch (to confirm). Who translates listing text is open |
| DEC-041 | Agent applications need basic details only; agents then enter property details per listing. No ID or licence document uploads required | Approved | 2026-11-25 | Settles the DEC-014 follow-up on documents |
| DEC-042 | Other languages are translated with Google Translate | Approved | 2026-11-25 | Answers who translates (DEC-040). Proposed method, to confirm: Google Cloud Translation API translates text when saved, the result is stored and editable by admin, marked as machine translated. Needs a Google Cloud account with billing and an API key in `.env`; free tier covers 500,000 characters a month, then a small per-character fee. Launch languages still read as English + Swahili |
| DEC-043 | About page team photos: photo 2 is Mr. Shabani Mseba Hassani, with his bio from Profile_Final; photo 1 is the lady Alex named for the team section | Approved | 2026-11-25 | Photo 1's name, role and bio are not in Profile_Final (it has three bios, all men): awaiting Alex. Files in assets/team/ |
| DEC-044 | The website team section shows only two people: Mr. Shabani Mseba Hassani and the lady in photo 1. Mr. Soba Sang'anya and Mr. Rashid A. Kakungu are not shown | Approved | 2026-11-25 | Alex: "Remove other people". Narrows DEC-024 (profile with team bios) for the team section only; the organisation chart is not affected unless Alex says so |
| DEC-045 | The lady in team photo 1 is Ms. Joy Samuel Massawe, Real Estate Practitioner, with her bio from Alex's copy of the final profile. Name spelled Hassani for Mr. Shabani Mseba Hassani | Approved | 2026-11-25 | Completes DEC-043. Our PDF copy of the profile lacks her page; Alex's screenshot is the source. Text in docs/TEAM.md; grammar clean-up proposed, not approved |
| DEC-046 | Team content uses only what the company profile states: original bio wording, no added job titles (none for Mr. Mseba; Ms. Massawe's "Real Estate Practitioner" is in her bio) | Approved | 2026-11-25 | Alex: "No if not mentioned". Proposed grammar clean-up dropped |
| DEC-047 | Property page addresses (URLs) are created from the property details when the listing is uploaded (e.g. /property/5-bedroom-house-mbezi-beach-mgr-0002), and every page must be indexable by search engines | Approved | 2026-11-25 | Replaces the `#` addresses in the prototype. Supports DEC-027, DEC-031 |
| DEC-048 | FAQ content rewritten around the questions most asked in Tanzania, including guidance for foreign buyers and tenants | Approved | 2026-11-25 | FAQ page exists in the prototype but its content is replaced. Content is a draft for Alex's review |
| DEC-049 | Only info@ is shown on the website. Contact forms route to the right mailbox by the type the visitor picks (sales, rentals, management, support, general) | Approved | 2026-11-25 | Narrows how DEC-036 addresses are displayed; routing per docs/BRAND_AND_CONTACTS.md |
| DEC-050 | Approx. converted price shown next to the official price (DEC-020, 021); prototype 'never converted' wording replaced | Approved | 2026-11-25 | Applies review item 5 |
| DEC-051 | Price display options per listing, chosen by agent, admin or super admin: Fixed, Negotiable, Slightly negotiable, plus optional 'From' and 'Price on request' | Approved | 2026-11-25 | Settles the open part of DEC-039 |
| DEC-052 | Newsletter sign-up stays on the website (home and footer), with stored subscribers | Approved | 2026-11-25 | Moves newsletter from 'suggested, not approved' into scope. Backend needs a subscribers table, consent and unsubscribe |
| DEC-053 | Remove all Google Maps links from the website | Approved | 2026-11-25 | Extends DEC-032 |
| DEC-054 | Optimise photos (WebP, several sizes); add SEO extras (structured data, share image, sitemap); fix code warnings | Approved | 2026-11-25 | Review S3, S4, S7 |
| DEC-055 | Draft Privacy Policy and Terms and Conditions based on Tanzanian law (incl. Personal Data Protection Act 2022) | Approved | 2026-11-25 | Drafts for Alex's review; a lawyer check is still advised |
| DEC-056 | Services page modernised and extended with the extra services from the final profile (property consultation, legal inputs, joint ventures, mortgage and financing, sales and marketing opportunities) | Partly superseded by DEC-072 | 2026-11-25 | Settles Conflict 6 / review S8. Mortgage and financing removed by DEC-072 |
| DEC-057 | Footer simplified: remove the Properties column; company links and all services (incl. property consultation and joint venture) under Company. Social media icons shown with no links for now | Approved | 2026-11-25 | Alex, 2026-11-25 |
| DEC-058 | Modernise the home hero image, the Services page and the Insights/Blog section | Approved | 2026-11-25 | Alex, 2026-11-25 |
| DEC-059 | Frontend and backend are planned and built together, section by section (DEC-035), following plan/docs/BUILD_PLAN.md | Approved | 2026-11-25 | Building starts only when Alex says so; this repo branch holds the plan only |
| DEC-060 | Logo set approved | Approved | 2026-11-25 | Closes the review in DEC-037. Files in plan/assets/brand/logo/ |
| DEC-061 | Target audience includes international buyers and tenants (USA, Europe, Australia, Canada, China and others), as well as Tanzanian clients | Approved | 2026-11-25 | Affects languages, USD prominence, FAQ for foreigners, date and phone formats, SEO in English |
| DEC-062 | The project plan lives in the frontend repo under plan/, with AGENTS.md at the root so any AI agent can work from it | Approved | 2026-11-25 | Alex: "all the files be submitted to repo". Secrets never go in the repo |
| DEC-063 | The website launches in English only. It is still built multilingual (DEC-040) so other languages can be added later with Google Translate (DEC-042) | Approved | 2026-11-25 | Closes PND-013. Swahili and other languages are not at launch |
| DEC-064 | Search locations start with Dar es Salaam areas; admin adds more regions and areas later | Approved | 2026-11-25 | Closes PND-014. Area list seeded in backend section 2 |
| DEC-065 | Admin and agent dashboards are built as Laravel server pages; the public site, client login and agent application form stay in React | Approved | 2026-11-25 | Closes PND-012. Simpler on cPanel, keeps the public site light |
| DEC-066 | Kennedy Karanja approves changes, sections and decisions on the owner's behalf; his approval counts as the owner's | Approved | 2026-11-26 | Kennedy, 2026-11-26. AGENTS.md §1 updated. Building started the same day (go-ahead for Phase A, F1) |
| DEC-067 | Header logo shown at about 140 px wide (88 px tall), meeting the 140 px minimum in docs/BRAND_AND_CONTACTS.md; header made taller to fit (desktop 84 → 104 px, phones 74 → 100 px). Header uses the full-colour logo because the header is white; footer uses the white logo, 88 px tall, with no white box | Approved | 2026-11-26 | Kennedy chose option B (taller header) over A (keep size) and C (icon mark on phones). Applied in F1 |
| DEC-068 | Working cycle per section: plan → owner says "go" → build on branch `section/<phase>-<name>` → pull request with report → plan files (PROGRESS.md, CHANGELOG, MASTER_CHECKLIST, new decisions) updated in the same pull request → wait for the owner to approve and merge. Never push to main. plan/PROGRESS.md tracks live status | Approved | 2026-11-26 | Kennedy's development brief, 2026-11-26. Extends DEC-035. Recorded in AGENTS.md §2–3 |
| DEC-069 | The drawn map-like pictures on the property and contact pages are removed with the Google Maps links. Property pages show a plain address card (area as text, "exact address shared on enquiry"); the contact page keeps its existing Office address card | Approved | 2026-11-26 | Kennedy chose option B over keeping the pictures. Completes DEC-032 and DEC-053. Applied in F3 |
| DEC-070 | Home hero keeps the current Amber Coast Residences image (artist's impression, caption kept); only the layout is modernised: taller hero, lighter shading, tab-style Buy/Rent search, quick links to existing filters (For Sale, For Rent, Land, Commercial), and WebP copies of the hero image (800 and 1600 px) made once on the build machine, no new package | Approved | 2026-11-26 | Kennedy: "maintain hero", then "keep image, modernise layout" and "go" on the F4 plan. Narrows DEC-058 "new image" in BUILD_PLAN F4 |
| DEC-071 | The final company profile PDF (Masaki_Green_Realty_profile_Final) is added to the repo at plan/source/ so the building agent can read it directly | Approved | 2026-11-26 | Alex: "Yes". Earlier left out because the repo is public. Only this PDF; other draft PDFs stay out. Source per DEC-024 |
| DEC-072 | Masaki Green Realty does not offer Mortgage & Financing. It is removed from the Services page, the footer and the plan. Extra services are: Property Consultation, Legal Inputs, Joint Ventures & Partnerships, Sales & Marketing Opportunities (names as in the final profile) | Approved | 2026-11-26 | Kennedy: "they dont do Mortgage & Financing. so remove it". Partly supersedes DEC-056. The final profile has no Mortgage & Financing section (only a phrase in About us) |
| DEC-073 | Mr. Shabani Mseba Hassani's bio: three typos fixed ("thepast" → "the past", "an therefore" → "and therefore", "United State" → "United States"); every other word stays as in the profile. Ms. Massawe's bio stays word for word | Approved | 2026-11-26 | Kennedy: "spelling is fine", confirmed as "Fix the typos". Partly changes DEC-046 (original wording) for these three typos only |
| DEC-074 | The About page keeps its current mission, vision and core values (Trust, Integrity, Transparency, Excellence, from the earlier company profile), not the final profile's (Quality, Agility, Professionalism, Ability, Competence) | Approved | 2026-11-26 | Kennedy chose "Keep the current ones". Narrows DEC-024 (final profile as About source) for mission, vision and values |
| DEC-075 | Currency (interim): keep the current plan, each listing priced in TZS or USD as entered (DEC-007, DEC-020, DEC-021, DEC-061), until a Tanzanian lawyer advises on the Foreign Currency Usage Regulations, GN 198 of 2025 (in force 28 March 2025). Those regulations require prices for goods and services in Tanzania to be quoted, advertised and paid in TZS unless exempt. Legal risk recorded in PROJECT_SCOPE §3; the FAQ does not answer payment currency until then | Approved (interim) | 2026-11-26 | Kennedy chose option B. Found during F7 research (sources: Bank of Tanzania public notice 2 May 2025; DLA Piper, FB Attorneys, Dentons, Clyde & Co alerts). Affects F9, B8, F18, F19. Revisit when the lawyer answers |
| DEC-076 | Legal pages use the registered name "Masaki Green Realty Limited" (from the final company profile: "registered company under the Laws of the United Republic of Tanzania"). The brand name "Masaki Green Realty" stays everywhere else | Approved | 2026-11-26 | Kennedy: "yes". Closes the open "Limited" question (Conflict 3, MASTER_CHECKLIST Waiting #4) |
| DEC-077 | Data protection requests go to legal@masakigreenrealty.co.tz, shown on the Privacy Policy only. Adds a seventh company address to DEC-036; exception to DEC-049 (only info@ shown) for the Privacy Policy | Approved | 2026-11-26 | Kennedy, 2026-11-26. The mailbox must exist before launch (Waiting on Alex) |
| DEC-078 | Listing photos are converted once on the developer's machine to WebP (800 and 1600 px, never enlarged) with scripts/photos_to_webp.py (Python + Pillow, not an npm package) and committed; the browser picks the size via srcset. Originals kept in plan/assets/photos-original/, outside the website build. After the backend exists, uploads are converted on the server (B6) | Approved | 2026-11-26 | Kennedy chose option A over a Vite image plugin (new package). Applied in F10 |
| DEC-079 | Insights: branded navy/green article covers with the category icon replace the drawn illustrations (no listing photos, so a cover never suggests a specific property). The sample article "Understanding property prices listed in TZS and USD" is hidden from the site until the lawyer advises (DEC-075) | Approved | 2026-11-26 | Kennedy: "option b and go" on the F11 review, then merge of F10. Applied in F11 |
| DEC-080 | The contact and service forms keep the 7 visitor-friendly enquiry choices (Buying, Selling, Renting, Letting my property, Property management, Investment advice, General enquiry), labelled "What is this about?", each mapped to a mailbox: sales@ (Buying, Selling, Investment advice), rentals@ (Renting, Letting), management@, info@ (General). Table in docs/BRAND_AND_CONTACTS.md §5.1 | Approved | 2026-11-26 | Kennedy chose option B over replacing them with Sales, Rentals, Management, Support, General. Applies DEC-049 routing. Whether to add a support@ choice is open |
| DEC-081 | Backend layout and version: Laravel 13 (supports PHP 8.3–8.5; security fixes to Q1 2028) in a `backend/` folder of this repo; the React site stays in the repo root. Composer targets PHP 8.3 (`config.platform.php`) so `vendor/` runs on the server's PHP 8.5; final PHP 8.5 check on the test subdomain (B20). `public/index.php` sets the public path to its own folder (`public_html` on cPanel); uploads use an `uploads` disk at `UPLOADS_PATH` (`public_html/uploads`). File sessions and cache until database tables exist (B2/B3). The Laravel starter's own AGENTS.md/CLAUDE.md are removed: the repo-root AGENTS.md is the only rulebook | Approved | 2026-11-26 | Kennedy chose option A (same repo) over a separate backend repo. Applied in B1 |

## Pending decisions

| ID | Decision required | Status | Notes |
| --- | --- | --- | --- |
| PND-001 | Price display options | Decided | Per-listing setting (DEC-039) |
| PND-002 | Final backend and frontend technology | Decided | Laravel (DEC-026) + React (DEC-025) |
| PND-003 | Hosting compatibility and capabilities | Partly known | Basic shared cPanel 138, Apache 2.4.71, MariaDB 10.11.19, PHP 8.5 (see docs/HOSTING.md). No SSH, Composer or FFmpeg (2026-11-25). Still unknown: cron, disk limits, PHP extensions |
| PND-004 | Administration and staff roles | Decided | DEC-015 + DEC-028 |
| PND-005 | WhatsApp integration method | Decided | Company number, click-to-chat (DEC-038) |
| PND-006 | Map and location implementation | Closed | No maps (DEC-032). Region / city / neighbourhood list still needed for search |
| PND-007 | Final frontend design framework | Decided | React (DEC-025) |
| PND-008 | Search engine indexing for React pages | Decided | Pre-rendering (DEC-027) |
| PND-009 | Languages | Decided | Multilingual (DEC-040); translation by Google Translate (DEC-042); exact launch languages to confirm |
| PND-010 | Currency display (header switcher or both prices shown) | Pending | Added 2026-11-25 |
| PND-012 | Admin and agent dashboard UI | Decided | Laravel pages (DEC-065) |
| PND-011 | How to watermark videos without FFmpeg | Closed | Not included (DEC-029, then DEC-030) |
| PND-013 | Launch languages | Decided | English at launch (DEC-063) |
| PND-014 | Region / city / neighbourhood list for search filters | Decided | Dar es Salaam areas first (DEC-064) |
