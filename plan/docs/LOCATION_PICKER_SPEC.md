# Spec — Typed locations on listings (B21)

Status: **built, in review** (DEC-124, Alex "Yes", 2026-11-30; built 2026-11-30 on `section/f-b21-typed-locations`, §10 answers confirmed by Kennedy: all three recommendations). Update notes: `plan/docs/updates/1.1.0-b21-typed-locations.md`.
Follow AGENTS.md: tell Alex what you will build before you start, build on branch `section/f-b21-typed-locations`, one pull request, then stop and wait.

## 1. The problem
On the listing form (`backend/resources/views/listings/_form.blade.php`, used by the admin and agent listing pages) **Location** is a plain `<select>` filled from active rows of `locations` (`ListingForm::data()`). Super admins, admins and agents can only pick one of the 11 seeded areas (DEC-064). If a property is in an area that is not on the list (for example Kigamboni), they cannot list it until someone adds the area under Admin > Lists > Locations.

## 2. What Alex approved (DEC-124)
1. The location field becomes a **type-to-search box**. As the person types, matching saved locations appear ("Mas…" shows Masaki, Dar es Salaam).
2. If nothing matches, the person can choose **Add "Kigamboni"** and the listing saves with the new location.
3. New locations are **added to the `locations` table automatically**, so the next person sees them as suggestions.
4. **No duplicates:** matching ignores capital letters and extra spaces, so "masaki " or "MASAKI" picks the existing Masaki instead of creating a second one.
5. Locations **added by an agent** are marked **unreviewed**. An admin or super admin can **approve, rename or merge** them. Locations **added by an admin or super admin** go live straight away.
6. **Search and the public filters read from the same `locations` list**, so listings with a new location still show up.

Out of scope: maps or coordinates (DEC-032), public visitors adding locations, changes to the React website.

## 3. Current code to build on
| Where | What it does now |
| --- | --- |
| `backend/app/Models/Location.php` | `region`, `city`, `area`, `slug`, `sort_order`, `is_active`; `scopeActive()`, `label()` ("Masaki, Dar es Salaam") |
| `backend/database/migrations/2026_11_26_000100_create_lookup_tables.php` | `locations` table, unique `(region, city, area)`, unique `slug` |
| `backend/app/Support/ListingForm.php` | Passes active locations (plus a listing's switched-off current one) to the form |
| `backend/app/Support/PropertyInput.php` line ~43 | Validates `location_id` exists and is active (or is the listing's current one) |
| `backend/app/Http/Controllers/Admin/ListsController.php` | Admin > Lists > Locations: add, edit, switch off; slug rule in `slug()` |
| `backend/app/Support/PublicListings.php` | Public search: filters by `region` / `city` / `area`, keyword search matches location names |
| `backend/app/Http/Controllers/Api/PropertyController.php` (~line 125) | `/api/property-filters`: active locations grouped region → city → area with counts |
| `backend/public/js/staff.js` | Staff page scripts (no inline scripts allowed: content security policy, DEC-120) |

## 4. Database change
Add two columns to `locations`:

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `is_reviewed` | tinyint(1) | no | 1 | 0 = added by an agent and not yet reviewed. Index it. Existing rows become 1 (reviewed) |
| `created_by` | bigint(20) unsigned | yes | NULL | → `users.id`, **on delete set null**. Who typed it in. NULL for seeded rows |

Required:
- A new Laravel migration **and** `backend/database/sql/upgrade-b21-locations.sql` for phpMyAdmin (plain `ALTER TABLE`, safe to run on the live database: no data deleted or changed except the new columns' defaults). Regenerate `schema.sql` with `build-sql.sh`.
- Update `plan/docs/DATABASE_SCHEMA.md` (the `locations` table).

## 5. The listing form (admins, super admins, agents)
**Field behaviour**
- Replace the `<select>` with an accessible combobox (ARIA combobox/listbox pattern: arrow keys, Enter, Escape, screen-reader labels). Script in `public/js/staff.js`, **no new packages** (AGENTS.md §5) and no inline script (DEC-120).
- **Works without JavaScript:** the page still renders the current `<select>`; the script turns it into the combobox. Without the script, a small "Not in the list? Add a new area" section with the three text fields below is shown.
- Typing 1 or more letters shows up to 10 matches on area, city or region, labelled like `label()` ("Kariakoo, Dar es Salaam"; "Kisemvule, Mkuranga, Pwani"). Matches at the start of a word come first.
- Who sees what in the suggestions:
  - Admins and super admins: all active locations; unreviewed ones carry a small "unreviewed" tag.
  - Agents: reviewed active locations, **plus unreviewed ones they added themselves** (so a typo by one agent does not spread to others).
- When nothing matches, the last row reads **Add "<typed text>" as a new area**. Choosing it opens two more fields, **City** and **Region**, each with suggestions from the existing values and pre-filled with "Dar es Salaam" (DEC-064, the main market). Area, city and region are all required (the table needs all three).
- The new location is **created when the listing is saved**, not when the row is clicked, so abandoned forms leave nothing behind. The form sends either `location_id`, or `new_location[area]`, `new_location[city]`, `new_location[region]`.

**Small search address (staff only)**
- One read-only JSON route for the combobox, e.g. `GET /admin/locations/search?q=` and `GET /agent/locations/search?q=` (or one shared route), behind the same login and role middleware as the listing pages, rate-limited (e.g. 60/min). Returns `[{id, label, area, city, region, unreviewed}]`. Not added to the public API.

**Saving (in `PropertyInput`)**
1. Clean the three typed values: trim, collapse repeated spaces into one, limit to the column lengths (area 120, city 80, region 80). Keep the person's spelling and capitals otherwise (e.g. "Mbezi Beach (Africana)").
2. Look for an existing row with the same region, city and area **ignoring case and extra spaces** (the table's `utf8mb4_unicode_ci` collation already ignores case; compare the cleaned values).
   - Found and active: use it. No new row.
   - Found but switched off: admins and super admins get "Kigamboni is in the list but switched off. Switch it back on?" (one click, then use it). Agents get a plain message to pick another area or ask an admin.
   - Not found: create it with a slug from the existing rule in `ListsController::slug()` (move it to a shared helper so both use the same code), `is_active = 1`, `created_by = current user`, `is_reviewed = 1` for super admin / admin, `0` for agents.
3. Do it in the same database transaction as the listing save; a failed save creates no location.
4. Record it in the activity log ("Agent Jane added the location Kigamboni, Dar es Salaam (unreviewed)").
5. Use the same cleaning and duplicate check in Admin > Lists > Locations (add and edit), so the two ways of adding can never create duplicates.

## 6. Reviewing agent-added locations (admin, super admin)
- Admin > Lists > Locations gets a **Needs review (N)** filter at the top, showing who added each one, when, and which listings use it.
- The admin dashboard's "items waiting" box (DEC-117) shows the count with a link.
- Actions on an unreviewed location:
  - **Approve**: `is_reviewed = 1`.
  - **Rename**: edit area, city or region (same duplicate check), then it is approved. While a location is unreviewed its slug may be rebuilt on rename because it has never been public; reviewed locations keep the current slug behaviour.
  - **Merge into…**: choose an existing location; every listing using the unreviewed one moves to it, then the unreviewed row is deleted (no listing data is lost). One transaction; activity log records "merged Kigamboni Kusini into Kigamboni (3 listings moved)".
- Merge is also allowed for reviewed locations (admins tidying the list), using the same screen.

## 7. Listing approval and the public site
- Every listing already needs admin approval (DEC-023). On the listing approval page, a listing whose location is unreviewed shows the note **"New location from the agent: Kigamboni, Dar es Salaam"** with Approve / Rename / Merge buttons. **The listing cannot be approved until its location is reviewed** (the approve button explains why). This keeps public pages free of unreviewed locations without hiding any approved listing.
- Public search, the keyword search, `/api/property-filters`, property pages, brochures, SEO and the sitemap all keep reading the same `locations` table. Add `is_reviewed = 1` to `/api/property-filters` (so filters never list an unreviewed area); because of the approval rule above, every published listing already has a reviewed location, so it is always findable through the filters.
- Counts in `/api/property-filters` and the "similar listings" logic need no other change.

## 8. Tests (Laravel feature tests; add a browser test to the B19 suite)
- Admin adds a new location by typing: listing saved, location live (`is_reviewed = 1`), `created_by` set.
- Agent adds one: location saved with `is_reviewed = 0`; another agent does not see it in suggestions; the agent who added it does.
- "masaki", " MASAKI ", "Masaki  " all reuse the existing Masaki row; no new row.
- Switched-off match: admin can switch it on; agent gets the message; no duplicate created.
- Failed listing validation creates no location.
- Approve, rename (with duplicate check) and merge (listings moved, row deleted, activity logged).
- A listing with an unreviewed location cannot be approved; after the location is approved it can, and it appears in `/api/property-filters` and the public search.
- Search route: agents and admins only; clients and visitors get 401/403; rate limit works.
- Browser test: type, pick a suggestion, add a new area, keyboard only, on desktop and phone width, no script errors or content-security-policy reports.
- All existing tests still pass (`php artisan test`, lint, the browser suite).

## 9. Delivering the update to the live site (no SSH, no Composer)
This is a **small update, not a fresh install**. The database, uploaded photos and `.env` stay as they are. In the pull request description **and** in the update notes, the build agent must give:
1. **The exact list of changed files** with where each goes on the server, e.g. `masaki-app/app/Support/PropertyInput.php`, `public_html/js/staff.js`. Only files that changed; `vendor` must not change (no new packages). If the React website build changes, say so plainly, because then a full release (DEPLOYMENT §3) is needed instead.
2. **The database change as SQL**: `upgrade-b21-locations.sql`, imported in phpMyAdmin > Import, after a database backup.
3. **The cache step:** delete the files `masaki-app/bootstrap/cache/*.php` in File Manager (Laravel rebuilds them), then press Super admin > Settings > **Clear cache**.
4. A short check list after updating: open a listing form, type a known area, add a new one as an agent, review it as admin.

Also required: update `plan/docs/DEPLOYMENT.md` §3a (small updates; written with this spec) if anything about the steps differs, bump `VERSION` (e.g. 1.1.0) so the next release zip includes the change and its `upgrade-…sql`, and update DECISIONS (only if Alex changes something), CHANGELOG, PROGRESS, BUILD_PLAN, DATABASE_SCHEMA and API notes if a route is documented there.

## 10. Questions the build agent confirms with Alex before building
The spec fills these gaps with a recommended answer. Ask Alex once, in the pre-build message, and use the recommendation if Alex agrees:
1. New area's city and region default to **Dar es Salaam**, changeable. (Recommended.)
2. A listing with an unreviewed location **cannot be approved until the location is reviewed**. (Recommended; the alternative is approving both with one click.)
3. Agents see only reviewed locations **plus their own** unreviewed ones. (Recommended.)
