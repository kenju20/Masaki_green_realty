-- Masaki Green Realty — upgrade for B13b (FAQ, legal pages and team, DEC-112)
-- For a database installed before B13b (import upgrade-f24-newsletter.sql and upgrade-b13a-insights.sql
-- first if they haven't been). New installations don't need it: schema.sql includes it.
-- Import with phpMyAdmin > Import, after a backup (plan/docs/DEPLOYMENT.md §3). A second import stops
-- with "Table 'faq_groups' already exists" and changes nothing.
SET NAMES utf8mb4;

create table `faq_groups` (`id` bigint unsigned not null auto_increment primary key, `name` varchar(120) not null, `note` text null, `sort_order` smallint unsigned not null default '0', `is_active` tinyint(1) not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
create table `faqs` (`id` bigint unsigned not null auto_increment primary key, `faq_group_id` bigint unsigned not null, `question` varchar(300) not null, `answer` text not null, `sort_order` smallint unsigned not null default '0', `is_published` tinyint(1) not null default '1', `created_at` timestamp null, `updated_at` timestamp null) default character set utf8mb4 collate 'utf8mb4_unicode_ci';
alter table `faqs` add constraint `faqs_faq_group_id_foreign` foreign key (`faq_group_id`) references `faq_groups` (`id`) on delete restrict;
alter table `faqs` add index `faqs_is_published_index`(`is_published`);
alter table `pages` add `show_draft_notice` tinyint(1) not null default '1' after `key`;

INSERT INTO `migrations` (`migration`, `batch`) VALUES ('2026_11_26_000900_create_faq_tables_and_page_notice', 4);
