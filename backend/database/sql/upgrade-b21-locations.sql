-- Masaki Green Realty — upgrade for B21 (typed locations on listings, DEC-124), release 1.1.0
-- For a database installed from release 1.0.0 (schema.sql + seed.sql). New installations don't
-- need it: schema.sql already includes the change. Import with phpMyAdmin > Import, after a
-- database backup (plan/docs/DEPLOYMENT.md §3a).
-- Only adds two columns to `locations`; no data is deleted or changed. Every existing location
-- becomes "reviewed" (is_reviewed = 1) with no "added by" (created_by = NULL).
-- Safe to import once; a second import stops with "Duplicate column name" and changes nothing.
SET NAMES utf8mb4;

ALTER TABLE `locations`
  ADD `is_reviewed` tinyint(1) NOT NULL DEFAULT 1 AFTER `is_active`,
  ADD `created_by` bigint(20) unsigned NULL DEFAULT NULL AFTER `is_reviewed`,
  ADD KEY `locations_is_reviewed_index` (`is_reviewed`),
  ADD CONSTRAINT `locations_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

INSERT INTO `migrations` (`migration`, `batch`)
  SELECT '2026_11_30_000100_add_review_columns_to_locations', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
