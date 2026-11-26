# Database Schema — Masaki Green Realty

Status: **placeholder (B1, 2026-11-26).** Written in full in backend section 2 (B2), from the table list in docs/BACKEND_CHECKLIST.md §2. Updated whenever tables, fields or relations change (AGENTS.md §3).

- Database: MariaDB 10.11 (cPanel). Laravel 13 migrations **and** matching `.sql` files for phpMyAdmin (DEC-022): `schema.sql` (first install), `seed.sql`, `upgrade-<version>.sql` (later releases).
- No tables exist yet. B1 runs with file sessions and file cache (`backend/.env.example`); B2/B3 decide whether sessions and cache move to the database. The email queue uses the `jobs` table (B2, B12).

## Tables (to be designed in B2)
users, roles, agent_applications, agent_profiles, agent_display_settings, properties, property_translations, property_images, property_videos, categories, amenities, locations, price_display_options, enquiries, enquiry_notes, exchange_rates, pages, page_translations, blog_posts, blog_categories, tags, testimonials, team_members, settings, activity_log, jobs, password_resets, newsletter_subscribers.
