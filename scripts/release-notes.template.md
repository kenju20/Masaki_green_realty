# Masaki Green Realty website — release v{{VERSION}}

Built {{DATE}} from commit {{COMMIT}} (https://github.com/kenju20/Masaki_green_realty). Full instructions: `plan/docs/DEPLOYMENT.md` in the repository; checks to run afterwards: `plan/docs/TEST_PLAN.md` §3.

## What is in this zip

| Item | What to do with it |
| --- | --- |
| `masaki-app.zip` | The app. Upload it to your home folder `/home/CPUSER` and Extract it there: it already contains the folder `masaki-app/`, so don't extract it inside a folder of that name (DEPLOYMENT §2.2). For the test install, rename the result to `masaki-staging`. Turn on File Manager > Settings > Show Hidden Files first. Then copy everything inside its `public` folder into `public_html` (or the subdomain's folder) and change the three paths in `index.php`. |
| `sql/schema.sql`, `sql/seed.sql` | **First installation only.** phpMyAdmin > Import, in this order (§2.5). They are also inside the app at `database/sql/`. |
| `sql/real-listings.sql` | First installation only: the 8 real listings. Then upload `uploads/properties` into `public_html/uploads/`. |
| `sql/content.sql` | First installation only: FAQ, legal pages and team. Then upload `uploads/team` into `public_html/uploads/`. |
| `sql/insights-drafts.sql` | First installation only: the 6 Insights articles as drafts (nothing is public until an admin publishes them). |
| `uploads/` | Photos for the two files above. |
| `sql/upgrade-*.sql` | **Updating an existing site only**, never on a first installation (the `schema.sql` above already includes them). A site installed from v1.0.0 imports `upgrade-b21-locations.sql` once, after a backup (DEPLOYMENT §3 step 4). |

There is **no `.env` file and no app key** in this zip: the repository is public. Copy `.env.example` to `.env` in the app folder and fill it in (§2.6). The `APP_KEY` for each install (test and live) is given privately by the developer; never put it in Git, a ticket or a shared document.

## Settings that differ for the test install (staging)

| Setting | Test install | Live site |
| --- | --- | --- |
| Address | `https://staging.masakigreenrealty.co.tz` | `https://masakigreenrealty.co.tz` |
| `APP_ENV` | `staging` (search engines are kept out automatically) | `production` |
| `APP_URL`, `UPLOADS_URL` | the staging address (+ `/uploads`) | the live address (+ `/uploads`) |
| `SANCTUM_STATEFUL_DOMAINS` | `staging.masakigreenrealty.co.tz` | `masakigreenrealty.co.tz,www.masakigreenrealty.co.tz` |
| Database | its own database (e.g. `CPUSER_staging`) | `CPUSER_masaki` |
| `UPLOADS_PATH` | the subdomain's folder + `/uploads` | `/home/CPUSER/public_html/uploads` |
| `APP_KEY` | its own key | its own key |

Everything else is the same as `.env.example` (`APP_DEBUG=false`, secure cookies, `QUEUE_CONNECTION=database`).

## Going live

Only with Alex's approval, after a backup, when every item in `plan/docs/GO_LIVE.md` is ticked.
