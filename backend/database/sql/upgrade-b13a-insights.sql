-- Masaki Green Realty — upgrade for B13a (Insights management, DEC-111)
-- For a database installed before B13a (from the B2 or F24 files; import upgrade-f24-newsletter.sql
-- first if it hasn't been). New installations don't need it: schema.sql and seed.sql include it.
-- Import with phpMyAdmin > Import, after a backup (plan/docs/DEPLOYMENT.md §3). A second import
-- stops with "Duplicate column name" and changes nothing.
SET NAMES utf8mb4;

ALTER TABLE `blog_categories` ADD `is_active` tinyint(1) NOT NULL DEFAULT 1 AFTER `sort_order`;

INSERT IGNORE INTO `blog_categories` (`name`, `slug`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
('Property Investment', 'property-investment', 1, 1, NOW(), NOW()),
('Buying and Selling Guides', 'buying-and-selling-guides', 2, 1, NOW(), NOW()),
('Renting and Leasing', 'renting-and-leasing', 3, 1, NOW(), NOW()),
('Property Management', 'property-management', 4, 1, NOW(), NOW()),
('Tanzania Real Estate Market', 'tanzania-real-estate-market', 5, 1, NOW(), NOW()),
('Property News and Updates', 'property-news-and-updates', 6, 1, NOW(), NOW()),
('Home and Lifestyle', 'home-and-lifestyle', 7, 1, NOW(), NOW());

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_26_000800_add_is_active_to_blog_categories', 3);
