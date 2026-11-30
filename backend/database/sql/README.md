# Database SQL files (B2, DEC-022)

The server has no SSH, so `php artisan migrate` can't run there. Instead, each release ships plain `.sql` files that the installer imports with **cPanel > phpMyAdmin > Import**. They are generated from the Laravel migrations, so the two never disagree.

| File | When | Contents |
| --- | --- | --- |
| `schema.sql` | First installation only | All tables, no data. No `DROP TABLE` lines: importing it again on a live site stops with an error instead of wiping data |
| `seed.sql` | First installation only, right after `schema.sql` | Starting data: 9 categories, 16 amenities, 11 search areas, 5 price display options, site settings, first Super admin (no password, DEC-082), and the `migrations` list |
| `upgrade-<version>.sql` | Each later release that changes the database | Only the changes since the previous release |
| `upgrade-f24-newsletter.sql` | Only for a database installed from the B2 files (before F24) | Adds `newsletter_subscribers.confirmed_at` (DEC-109) |
| `upgrade-b13a-insights.sql` | Only for a database installed before B13a (after the F24 upgrade) | Adds `blog_categories.is_active` and the 7 Insights categories (DEC-111) |
| `upgrade-b13b-content.sql` | Only for a database installed before B13b (after the B13a upgrade) | Adds the `faq_groups` and `faqs` tables and `pages.show_draft_notice` (DEC-112) |
| `upgrade-b21-locations.sql` | A database installed from release 1.0.0 (release 1.1.0) | Adds `locations.is_reviewed` and `locations.created_by` (typed locations, DEC-124). Changes no data |

## Rebuilding `schema.sql` and `seed.sql`

On the developer's computer, with a local MariaDB 10.11:

```bash
cd backend
DB_USER=your_local_user DB_PASS=your_local_password bash database/sql/build-sql.sh
```

The script creates a throw-away database, runs the migrations and seeders, exports both files and drops the database. Commit the regenerated files with the migration change, in the same pull request.

## Writing an `upgrade-<version>.sql`

1. Write the change as a new Laravel migration (never edit a migration that has already shipped).
2. Restore a local database to the **previous** release (import that release's `schema.sql` + `seed.sql` + earlier upgrade files).
3. Print the SQL the new migrations would run: `php artisan migrate --pretend --force` (pointing `.env` at that database). Copy the statements into `upgrade-<version>.sql`, add the same header as `schema.sql`, and add an `INSERT INTO migrations` line for each new migration.
4. Test: import the upgrade file into the restored database, then compare its tables with a fresh `schema.sql` build (`mariadb-dump --no-data`), and run the app's tests.
5. List the file in the release notes. On the server, import **only** the upgrade file (DEPLOYMENT.md §3), after a backup.

Never put passwords, keys or personal data in any `.sql` file in this repository: it is public.
