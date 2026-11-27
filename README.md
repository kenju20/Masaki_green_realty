# Masaki Green Realty: frontend presentation prototype

> **Project plan and AI working rules:** start with [AGENTS.md](AGENTS.md), then [plan/README.md](plan/README.md). Nothing in the plan is built until Alex approves it.

The Masaki Green Realty website: React + Vite (repo root) with a Laravel backend in `backend/`. Since F17 the listings come from the backend's API, and since F20 clients can register and sign in (`/account`); articles, FAQ and page text are still built in until F26.

## Commands

```bash
npm install       # once
npm run dev       # local development server (start the backend too: cd backend && php artisan serve; /api is forwarded to it)
npm run build     # production build -> dist/
npm run preview   # serve dist/ locally to test it
npm run build:release  # build, pre-render every public page and copy into the Laravel app (backend/)
```

Pages use normal addresses (`/properties`, `/property/<slug>`); since F15 the Laravel app in `backend/` serves the site in production. Deploy with **plan/docs/DEPLOYMENT.md** (CPANEL_DEPLOYMENT.md describes the old static prototype).

## Where things live

| Path | What |
|---|---|
| `src/data/company.js` | Verified company facts, services and contact details (from the company profile and requirements v1.1) |
| `src/data/properties.js` | **Sample** property listings, the 9 approved categories and the statuses |
| `src/data/articles.js` | **Sample** Insights articles |
| `src/data/faqs.js` | FAQ content |
| `src/assets/brand/` | Header and footer logos from the approved logo set (`plan/assets/brand/logo/`, DEC-060) |
| `public/` favicons, `site.webmanifest`, `images/brand/` | Browser icons, app icons and the social share image (same logo set) |
| `src/assets/photos/` | Listing photos as WebP (800 and 1600 px), made from `plan/assets/photos-original/` (see below) |
| `src/components/` | Header, footer, property card, forms, image component, icons |
| `src/pages/` | All pages |
| `src/lib/store.jsx` | Saved, compare and recently viewed (browser localStorage) |
| `src/styles.css` | All styling; the brand tokens are at the top |
| `backend/` | Laravel 13 backend (Phase B onwards); see `backend/README.md` |

## Listing photos

Listings and their photos are added in the admin and agent dashboards; uploaded photos are converted on the server (B6). Nothing in this folder needs changing for a new listing.

The website bundles only the few decorative photos used on Home, Services and About (`src/assets/photos/`, `<key>-800.webp` and `<key>-1600.webp`). To change one: put the original in `plan/assets/photos-original/`, list its key in `KEEP` in `scripts/photos_to_webp.py`, run the script (needs Python 3 and Pillow on your computer), then rebuild. The originals of the 8 real listings stay in `plan/assets/photos-original/` for the one-time import (`php artisan listings:import-real`). Use licensed images only, and do not present stock photos as a specific listed property.

## Rules this prototype follows

- **Brand colours:** navy `#07274e`, green `#238411` and white, plus neutral greys only.
- **Prices:** shown as listed, in each property's own currency (DEC-050, DEC-075). The compare page warns when currencies are mixed.
- **Availability:** Sold, Rented and Unavailable properties are hidden from listings.
- **Content:** no invented company history, statistics, awards or testimonials. Sample content is labelled as sample.
- **Email:** only `info@masakigreenrealty.co.tz` is shown. The other proposed addresses wait for confirmation.
- **Forms:** they never claim a message was delivered.

## Releases

Version in `VERSION`. A `v*` tag makes GitHub build the cPanel release zip, install-test it on PHP 8.5 and publish it on the Releases page (`.github/workflows/release.yml`). By hand: `npm run release` (zip in `build/`). Install steps: `plan/docs/DEPLOYMENT.md`; before opening: `plan/docs/GO_LIVE.md`.

