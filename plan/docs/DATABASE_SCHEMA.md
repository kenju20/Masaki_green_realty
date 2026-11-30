# Database Schema — Masaki Green Realty

Status: **B2, 2026-11-26.** Generated from the Laravel migrations in `backend/database/migrations/` running on MariaDB 10.11, then annotated. Update this file in the same pull request as any migration change (AGENTS.md §3).

- **Database:** MariaDB 10.11, `utf8mb4_unicode_ci`. 34 tables.
- **SQL files for phpMyAdmin (DEC-022):** `backend/database/sql/schema.sql` (structure, first install) and `seed.sql` (starting data), built by `backend/database/sql/build-sql.sh`. Later releases ship `upgrade-<version>.sql` (process in `backend/database/sql/README.md`).
- **Not in the database (DEC-081):** sessions and cache use files.
- **Fixed lists are enums** (changing them needs an upgrade SQL file): user role and status, property transaction, rent term, currency, availability (5) and publication (4), agent application status (5), enquiry source, route and status (6), exchange-rate source, blog post status, setting type. **Lists admin can change are tables:** categories, amenities, locations, price display options, blog categories, tags.

## How the tables connect

```
users ─┬─< properties (agent_id, created_by, approved_by)
       ├── agent_profiles (1:1) ── agent_display_settings (1:1, by user)
       ├─< agent_applications (reviewed_by, user_id once approved)
       ├─< enquiries (agent_id, assigned_to) ─< enquiry_notes
       ├─< blog_posts (author_id), exchange_rates (entered_by), activity_log, pages (updated_by)
categories ─< properties >─ locations
price_display_options ─< properties
properties ─< property_translations (one per locale)
           ─< property_images, property_videos
           >─< amenities (property_amenity)
           ─< enquiries (property_id, kept if the listing is deleted)
pages ─< page_translations;  blog_categories ─< blog_posts >─< tags (post_tag)
```

## Decisions reflected in the schema

| Rule | Where | Decision |
| --- | --- | --- |
| Roles Super admin, Admin, Agent, Client; role never mass-assigned | `users.role` (enum), User model | DEC-015, DEC-016, DEC-028 |
| First Super admin seeded with no password | `users.password` nullable; `SuperAdminSeeder` | DEC-082 |
| Agents apply with basic details only; admin approves | `agent_applications` | DEC-014, DEC-041 |
| Admin chooses which agent details show | `agent_display_settings` (per agent; new agents: name, photo, bio shown) | DEC-019, DEC-086 |
| Every listing approved before going live | `properties.publication`, `approved_by`, `approved_at`, `review_comment` | DEC-023 |
| Address from details at upload, stable | `properties.slug` (unique): title + area + reference, fixed after first publishing | DEC-047, DEC-089 |
| Agent's price and currency are official; TZS or USD for now | `properties.price`, `currency` | DEC-021, DEC-075 (lawyer pending) |
| Per-listing price display | `price_display_options` (Fixed, Negotiable, Slightly negotiable, From, Price on request) | DEC-039, DEC-051 |
| Translatable listing and page text; machine translations marked | `property_translations`, `page_translations` (`is_machine_translated`) | DEC-040, DEC-042, DEC-063 |
| Photos and videos stored on the hosting, no watermark | `property_images`, `property_videos` (paths on the `uploads` disk) | DEC-030, DEC-034, DEC-081 |
| Enquiry routing to mailboxes | `enquiries.route` (sales, rentals, management, general, support) | DEC-049, DEC-080 |
| PDPA consent | `enquiries.consent_at`, `newsletter_subscribers.consent_at` | DEC-055 |
| Newsletter with unsubscribe | `newsletter_subscribers.unsubscribe_token`, `unsubscribed_at` | DEC-052 |
| Bank of Tanzania rate with manual fallback | `exchange_rates.source` (bot, manual), `rate_date` | DEC-021 |
| Permanent deletion by Super admin only | `properties.deleted_at` (soft delete) | DEC-028 |
| Search areas: Dar es Salaam first | `locations` (10 Dar es Salaam areas + Kisemvule, Pwani) | DEC-064 |
| Staff type new locations; agents' additions reviewed | `locations.is_reviewed`, `locations.created_by` | DEC-124 |

## Starting data (`seed.sql`)
9 categories · 7 Insights categories · 16 amenities · 11 locations · 5 price display options · 11 settings (names, contacts, WhatsApp, emails, locale, unlinked social accounts) · 1 Super admin (`admin@masakigreenrealty.co.tz`, no password).

## Added later (upgrade SQL files)
- **F24** (`upgrade-f24-newsletter.sql`): `newsletter_subscribers.confirmed_at` (double opt-in, DEC-109). Included in `schema.sql` for new installations.
- **B13a** (`upgrade-b13a-insights.sql`): `blog_categories.is_active`, and the 7 Insights categories as starting data (DEC-111).
- **B13b** (`upgrade-b13b-content.sql`): `faq_groups` and `faqs` tables, and `pages.show_draft_notice` (DEC-112).
- **B21** (`upgrade-b21-locations.sql`, release 1.1.0): `locations.is_reviewed` and `locations.created_by` (typed locations on listings, DEC-124). Existing rows become reviewed with no "added by".
- Anything else is recorded here when added.

## Tables and columns

## People and access


### `users`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `name` | varchar(255) | no |  |  |
| `email` | varchar(255) | no |  | unique |
| `phone` | varchar(30) | yes |  |  |
| `role` | enum('super_admin','admin','agent','client') | no | client | indexed |
| `status` | enum('active','suspended') | no | active |  |
| `email_verified_at` | timestamp | yes |  |  |
| `password` | varchar(255) | yes |  |  |
| `remember_token` | varchar(100) | yes |  |  |
| `last_login_at` | timestamp | yes |  |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `password_reset_tokens`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `email` | varchar(255) | no |  | primary key |
| `token` | varchar(255) | no |  |  |
| `created_at` | timestamp | yes |  |  |

## Agents


### `agent_applications`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `name` | varchar(120) | no |  |  |
| `email` | varchar(255) | no |  | indexed |
| `phone` | varchar(30) | no |  |  |
| `photo_path` | varchar(255) | yes |  |  |
| `bio` | text | yes |  |  |
| `areas` | text | yes |  |  |
| `specialty` | varchar(160) | yes |  |  |
| `agreed_terms_at` | timestamp | no |  |  |
| `status` | enum('submitted','under_review','more_info_needed','approved','rejected') | no | submitted | indexed |
| `admin_note` | text | yes |  |  |
| `reviewed_by` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `reviewed_at` | timestamp | yes |  |  |
| `user_id` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `agent_profiles`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `user_id` | bigint(20) unsigned | no |  | unique; → `users` (cascade on delete) |
| `display_name` | varchar(120) | no |  |  |
| `slug` | varchar(140) | no |  | unique |
| `phone` | varchar(30) | yes |  |  |
| `photo_path` | varchar(255) | yes |  |  |
| `bio` | text | yes |  |  |
| `areas` | text | yes |  |  |
| `specialty` | varchar(160) | yes |  |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `agent_display_settings`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `user_id` | bigint(20) unsigned | no |  | unique; → `users` (cascade on delete) |
| `show_name` | tinyint(1) | no | 1 |  |
| `show_photo` | tinyint(1) | no | 1 |  |
| `show_bio` | tinyint(1) | no | 1 |  |
| `show_phone` | tinyint(1) | no | 0 |  |
| `show_email` | tinyint(1) | no | 0 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

## Lists managed by admin


### `categories`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `name` | varchar(80) | no |  |  |
| `slug` | varchar(80) | no |  | unique |
| `icon` | varchar(40) | yes |  |  |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `is_active` | tinyint(1) | no | 1 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `amenities`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `name` | varchar(80) | no |  | unique |
| `slug` | varchar(80) | no |  | unique |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `is_active` | tinyint(1) | no | 1 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `locations`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `region` | varchar(80) | no |  | indexed |
| `city` | varchar(80) | no |  |  |
| `area` | varchar(120) | no |  |  |
| `slug` | varchar(160) | no |  | unique |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `is_active` | tinyint(1) | no | 1 |  |
| `is_reviewed` | tinyint(1) | no | 1 | indexed. 0 = added by an agent on the listing form, not yet reviewed by an admin (B21, DEC-124) |
| `created_by` | bigint(20) unsigned | yes |  | → `users` (set null on delete). Who typed it in; NULL for seeded rows |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

Unique together: (region, city, area). The app also treats names that differ only in capitals or spaces as the same location (`App\Support\Locations::findMatch`). A merge moves listings to another location and deletes the row (B21).

### `price_display_options`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `code` | varchar(40) | no |  | unique |
| `label` | varchar(80) | no |  |  |
| `shows_price` | tinyint(1) | no | 1 |  |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `is_active` | tinyint(1) | no | 1 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

## Listings


### `properties`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `reference` | varchar(20) | no |  | unique |
| `slug` | varchar(200) | no |  | unique |
| `agent_id` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `created_by` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `category_id` | bigint(20) unsigned | no |  | → `categories` (restrict on delete) |
| `location_id` | bigint(20) unsigned | no |  | → `locations` (restrict on delete) |
| `transaction` | enum('sale','rent') | no |  | indexed |
| `rent_term` | enum('month','year') | yes |  |  |
| `price` | decimal(18,2) | yes |  |  |
| `currency` | enum('TZS','USD') | no | TZS | indexed |
| `price_display_option_id` | bigint(20) unsigned | yes |  | → `price_display_options` (set null on delete) |
| `bedrooms` | smallint(5) unsigned | yes |  |  |
| `bathrooms` | smallint(5) unsigned | yes |  |  |
| `size_m2` | decimal(12,2) | yes |  |  |
| `land_m2` | decimal(14,2) | yes |  |  |
| `floors` | varchar(40) | yes |  |  |
| `availability` | enum('available','reserved','sold','rented','unavailable') | no | available | indexed |
| `publication` | enum('draft','pending_review','published','archived') | no | draft | indexed |
| `review_comment` | text | yes |  |  |
| `approved_by` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `approved_at` | timestamp | yes |  |  |
| `published_at` | timestamp | yes |  |  |
| `featured` | tinyint(1) | no | 0 |  |
| `meta_title` | varchar(160) | yes |  |  |
| `meta_description` | varchar(320) | yes |  |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |
| `deleted_at` | timestamp | yes |  |  |

### `property_translations`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `property_id` | bigint(20) unsigned | no |  | → `properties` (cascade on delete) |
| `locale` | varchar(8) | no |  |  |
| `title` | varchar(200) | no |  |  |
| `short_description` | varchar(400) | yes |  |  |
| `description` | longtext | yes |  |  |
| `highlights` | longtext | yes |  |  |
| `is_machine_translated` | tinyint(1) | no | 0 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

Unique together: (property_id, locale).

### `property_amenity`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `property_id` | bigint(20) unsigned | no |  | primary key; → `properties` (cascade on delete) |
| `amenity_id` | bigint(20) unsigned | no |  | primary key; → `amenities` (cascade on delete) |

### `property_images`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `property_id` | bigint(20) unsigned | no |  | → `properties` (cascade on delete) |
| `path` | varchar(255) | no |  |  |
| `width` | smallint(5) unsigned | yes |  |  |
| `height` | smallint(5) unsigned | yes |  |  |
| `caption` | varchar(200) | yes |  |  |
| `alt` | varchar(200) | yes |  |  |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `is_cover` | tinyint(1) | no | 0 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `property_videos`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `property_id` | bigint(20) unsigned | no |  | → `properties` (cascade on delete) |
| `path` | varchar(255) | no |  |  |
| `mime` | varchar(60) | yes |  |  |
| `size_bytes` | bigint(20) unsigned | yes |  |  |
| `caption` | varchar(200) | yes |  |  |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

## Enquiries


### `enquiries`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `property_id` | bigint(20) unsigned | yes |  | → `properties` (set null on delete) |
| `agent_id` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `assigned_to` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `source` | enum('contact_form','property_form','service_form') | no | contact_form |  |
| `type_label` | varchar(80) | yes |  |  |
| `route` | enum('sales','rentals','management','general','support') | no | general | indexed |
| `name` | varchar(120) | no |  |  |
| `email` | varchar(255) | yes |  |  |
| `phone` | varchar(30) | yes |  |  |
| `message` | text | no |  |  |
| `consent_at` | timestamp | no |  |  |
| `status` | enum('new','pending_follow_up','contacted','qualified','converted','closed') | no | new | indexed |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `enquiry_notes`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `enquiry_id` | bigint(20) unsigned | no |  | → `enquiries` (cascade on delete) |
| `user_id` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `note` | text | no |  |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

## Currency


### `exchange_rates`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `base` | char(3) | no | USD |  |
| `quote` | char(3) | no | TZS |  |
| `rate` | decimal(18,6) | no |  |  |
| `source` | enum('bot','manual') | no | bot |  |
| `rate_date` | date | no |  | indexed |
| `fetched_at` | timestamp | yes |  |  |
| `entered_by` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

## Content


### `pages`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `key` | varchar(60) | no |  | unique |
| `show_draft_notice` | tinyint(1) | no | 1 | legal pages: "pending legal review" notice, switched off by the Super admin (B13b, DEC-112) |
| `updated_by` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `page_translations`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `page_id` | bigint(20) unsigned | no |  | → `pages` (cascade on delete) |
| `locale` | varchar(8) | no |  |  |
| `title` | varchar(200) | no |  |  |
| `content` | longtext | yes |  |  |
| `meta_title` | varchar(160) | yes |  |  |
| `meta_description` | varchar(320) | yes |  |  |
| `is_machine_translated` | tinyint(1) | no | 0 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

Unique together: (page_id, locale).

### `blog_categories`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `name` | varchar(80) | no |  |  |
| `slug` | varchar(80) | no |  | unique |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `is_active` | tinyint(1) | no | 1 | switched off in Admin > Lists, never deleted (B13a, DEC-111) |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `blog_posts`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `blog_category_id` | bigint(20) unsigned | yes |  | → `blog_categories` (set null on delete) |
| `author_id` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `slug` | varchar(200) | no |  | unique |
| `title` | varchar(200) | no |  |  |
| `summary` | varchar(400) | yes |  |  |
| `body` | longtext | yes |  |  |
| `cover_path` | varchar(255) | yes |  |  |
| `status` | enum('draft','scheduled','published','archived') | no | draft | indexed |
| `published_at` | timestamp | yes |  |  |
| `meta_title` | varchar(160) | yes |  |  |
| `meta_description` | varchar(320) | yes |  |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `tags`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `name` | varchar(60) | no |  |  |
| `slug` | varchar(60) | no |  | unique |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `post_tag`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `blog_post_id` | bigint(20) unsigned | no |  | primary key; → `blog_posts` (cascade on delete) |
| `tag_id` | bigint(20) unsigned | no |  | primary key; → `tags` (cascade on delete) |

### `testimonials`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `name` | varchar(120) | no |  |  |
| `role` | varchar(120) | yes |  |  |
| `quote` | text | no |  |  |
| `consent_confirmed` | tinyint(1) | no | 0 |  |
| `is_published` | tinyint(1) | no | 0 |  |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `team_members`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `name` | varchar(120) | no |  |  |
| `title` | varchar(120) | yes |  |  |
| `bio` | text | yes |  |  |
| `photo_path` | varchar(255) | yes |  |  |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `is_published` | tinyint(1) | no | 1 |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

## Site


### `settings`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `key` | varchar(80) | no |  | unique |
| `value` | text | yes |  |  |
| `type` | enum('string','text','boolean','integer','json') | no | string |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `activity_log`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `user_id` | bigint(20) unsigned | yes |  | → `users` (set null on delete) |
| `action` | varchar(60) | no |  |  |
| `subject_type` | varchar(120) | yes |  | indexed |
| `subject_id` | bigint(20) unsigned | yes |  |  |
| `details` | longtext | yes |  |  |
| `created_at` | timestamp | no | current_timestamp() |  |

### `newsletter_subscribers`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `email` | varchar(255) | no |  | unique |
| `consent_at` | timestamp | no |  |  |
| `confirmed_at` | timestamp | yes |  | double opt-in: counted only once confirmed (F24, DEC-109) |
| `source` | varchar(40) | yes |  | home, footer |
| `unsubscribe_token` | varchar(64) | no |  | unique |
| `unsubscribed_at` | timestamp | yes |  |  |
| `created_at` | timestamp | yes |  |  |
| `updated_at` | timestamp | yes |  |  |

### `faq_groups` (B13b, DEC-112)

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `name` | varchar(120) | no |  | e.g. Buying in Tanzania |
| `note` | text | yes |  | shown above the group's questions (e.g. not legal advice) |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `is_active` | tinyint(1) | no | 1 | hidden, not deleted |
| `created_at`, `updated_at` | timestamp | yes |  |  |

### `faqs` (B13b, DEC-112)

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `faq_group_id` | bigint(20) unsigned | no |  | → faq_groups (restrict delete) |
| `question` | varchar(300) | no |  |  |
| `answer` | text | no |  | simple editor text (DEC-110) |
| `sort_order` | smallint(5) unsigned | no | 0 |  |
| `is_published` | tinyint(1) | no | 1 | indexed |
| `created_at`, `updated_at` | timestamp | yes |  |  |

## Laravel system tables


### `jobs`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `queue` | varchar(255) | no |  | indexed |
| `payload` | longtext | no |  |  |
| `attempts` | smallint(5) unsigned | no |  |  |
| `reserved_at` | int(10) unsigned | yes |  |  |
| `available_at` | int(10) unsigned | no |  |  |
| `created_at` | int(10) unsigned | no |  |  |

### `job_batches`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | varchar(255) | no |  | primary key |
| `name` | varchar(255) | no |  |  |
| `total_jobs` | int(11) | no |  |  |
| `pending_jobs` | int(11) | no |  |  |
| `failed_jobs` | int(11) | no |  |  |
| `failed_job_ids` | longtext | no |  |  |
| `options` | mediumtext | yes |  |  |
| `cancelled_at` | int(11) | yes |  |  |
| `created_at` | int(11) | no |  |  |
| `finished_at` | int(11) | yes |  |  |

### `failed_jobs`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | bigint(20) unsigned | no |  | primary key |
| `uuid` | varchar(255) | no |  | unique |
| `connection` | varchar(255) | no |  | indexed |
| `queue` | varchar(255) | no |  |  |
| `payload` | longtext | no |  |  |
| `exception` | longtext | no |  |  |
| `failed_at` | timestamp | no | current_timestamp() |  |

### `migrations`

| Column | Type | Null | Default | Notes |
| --- | --- | --- | --- | --- |
| `id` | int(10) unsigned | no |  | primary key |
| `migration` | varchar(255) | no |  |  |
| `batch` | int(11) | no |  |  |
