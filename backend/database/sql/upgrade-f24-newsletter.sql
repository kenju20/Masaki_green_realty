-- Masaki Green Realty — upgrade for F24 (newsletter double opt-in, DEC-109)
-- For a database installed from the B2 schema.sql + seed.sql (before F24). New installations
-- don't need it: schema.sql already includes the change. Import with phpMyAdmin > Import,
-- after a backup (plan/docs/DEPLOYMENT.md §3). Safe to import once; a second import stops
-- with "Duplicate column name" and changes nothing.
SET NAMES utf8mb4;

ALTER TABLE `newsletter_subscribers` ADD `confirmed_at` timestamp NULL DEFAULT NULL AFTER `consent_at`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_26_000700_add_confirmed_at_to_newsletter_subscribers', 2);
