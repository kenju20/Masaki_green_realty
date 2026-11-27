# Frontend Review — Masaki Green Realty

Status: answered by Alex on 2026-11-25. Answers recorded as DEC-047 to DEC-059 and turned into plan/docs/BUILD_PLAN.md. Nothing has been changed in the code yet.
Repo reviewed: github.com/kenju20/Masaki_green_realty (latest commit 24 Nov 2026, "Add Masaki Green Realty frontend prototype (React + Vite)").
The other repo, kenju20/masakigreen (17 Nov), only holds two zip files from an earlier upload; treated as an older copy.

## 1. What is there now

- **Tech:** React 19, Vite 8, React Router 7, two web fonts (Fraunces, Plus Jakarta Sans). No backend; all content is in JS files.
- **Pages (15):** Home, Properties (search and filters), Property detail, Compare, Saved, Services, About, Insights + article, FAQ, Contact, Privacy, Terms, Cookies, 404.
- **Content:** 8 real listings (MGR-0001 to 0008, 61 photos) and 6 sample listings (SMP-001 to 006, drawn illustrations), sample blog articles, FAQ, draft legal text.
- **Checks run:** builds without errors; lint shows 3 minor warnings; no sideways scrolling on a phone (390 px) or desktop (1366 px).

## 2. What is good (keep)

- Clean, modern, professional look in the brand colours (navy #07274e, green #238411, white). Works well on mobile.
- Honest content: no invented history, stats or testimonials; sample items are labelled.
- Useful features already built: filters, sorting, comparison (with a mixed-currency warning), saved and recently viewed (in the browser, as DEC-033 allows), photo gallery, share buttons, print brochure, WhatsApp button, breadcrumbs.
- Good accessibility basics: skip link, labelled buttons, keyboard-friendly accordion, form errors announced.
- Enquiry form: validation, consent checkbox, spam honeypot.

## 3. Must change (follows decisions Alex already made)

| # | Now | Change | Decision |
| --- | --- | --- | --- |
| 1 | Page addresses use `#` (e.g. `/#/property/...`); search engines can't index these pages | Normal addresses (`/property/...`) with a server rewrite, plus pre-rendering | DEC-027, DEC-031 |
| 2 | Listings, articles and FAQ are typed into JS files | Load them from the Laravel API | DEC-025, DEC-026 |
| 3 | Enquiry form doesn't send; it hands over to WhatsApp | Send to the backend, which emails the right address and the agent | DEC-011, DEC-017, DEC-036 |
| 4 | Only info@ is shown | Show the six addresses where they fit (sales@, rentals@ etc.) | DEC-036 |
| 5 | "Prices are never converted" everywhere (FAQ, filters, compare, terms) | Show the approx. converted price with the Bank of Tanzania rate date; update the wording | DEC-020, DEC-021 |
| 6 | Price labels: exact / "From" / "Price on request" + a Negotiable tick | Use the per-listing options: Fixed, Negotiable, Slightly negotiable | DEC-039 |
| 7 | About page has no team section | Add Mr. Shabani Mseba Hassani and Ms. Joy Samuel Massawe (docs/TEAM.md) | DEC-024, DEC-043 to 046 |
| 8 | Old JPG logo, single favicon | New logo set: transparent/SVG logo, white footer logo, favicons, social share image | DEC-037 (after Alex's review) |
| 9 | English only | Answer: English at launch, built ready for more languages | DEC-040, DEC-063 |
| 10 | No client login or register | Add basic register, log in, reset password, profile | DEC-016, DEC-033 |
| 11 | No "Become an agent" page; property pages show only the company | Agent application form; show the agent's details that admin allows | DEC-014, DEC-019, DEC-041 |
| 12 | FAQ says only Masaki Green Realty lists properties | Update for approved agents | DEC-014 |
| 13 | Preview banner, 6 sample listings, sample articles | Remove before launch | Done: banner removed in F17; sample listing data, badges and styles removed in F25 (no sample articles were left); the release build now refuses sample content |

## 4. Suggested improvements (Alex to choose)

| # | Suggestion | Why |
| --- | --- | --- |
| S1 | Remove the newsletter sign-up (home and footer), or approve it | It isn't an approved feature and it currently saves nothing |
| S2 | "View on Google Maps" links on the property and contact pages: keep or remove? | DEC-032 says no maps; these are only links, not embedded maps |
| S3 | Smaller, faster photos (WebP, several sizes) | Photos are 8.4 MB in total, up to 370 KB each; slow on mobile data |
| S4 | Add SEO extras: structured data for listings, social share image, sitemap | Better Google results and nicer WhatsApp/Facebook previews |
| S5 | Show "Price on request" and "From" (developments) as extra price options | The site already uses them; decides the open DEC-039 question |
| S6 | Legal pages reviewed by a lawyer, with Tanzania's data protection law in mind | They are marked as drafts |
| S7 | Fix 3 small code warnings | Housekeeping |
| S8 | Services page: add the extra services from the final profile, if wanted | Open question (legal inputs, consultation, joint ventures, mortgage) |

## 5. Questions for Alex

1. Is kenju20/Masaki_green_realty the right repo, and is masakigreen just an old copy?
2. What changes do you already want? (Alex said there are some.)
3. Which suggestions S1 to S8 should go in?

## 6. Effect on the backend plan

- PND-012 (where the dashboards are built): this frontend has no login or dashboard parts yet, so either option is open. **Recommendation:** build the admin and agent dashboards as Laravel pages. They're simpler to deploy on cPanel and keep the public React site lighter. The public site, client login and agent application form stay in React. Alex approved this on 2026-11-25 (DEC-065).
