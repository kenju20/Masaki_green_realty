<?php

namespace App\Console\Commands;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Tag;
use App\Support\ArticleText;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Imports the website's current Insights articles into Admin > Insights as drafts (B13a, DEC-111),
 * from database/data/current-articles.json (exported from src/data/articles.js). Nothing becomes
 * public: an admin reviews and publishes each one. Runs on the developer's machine (no SSH);
 * with --export it writes insights-drafts.sql for phpMyAdmin (DEPLOYMENT.md §3).
 */
class ImportCurrentArticles extends Command
{
    protected $signature = 'insights:import-drafts {--export= : Also write insights-drafts.sql into this folder}';

    protected $description = 'Import the current Insights articles as drafts';

    public function handle(): int
    {
        $rows = json_decode(File::get(database_path('data/current-articles.json')), true);
        $sql = ['-- Masaki Green Realty: the current Insights articles as DRAFTS (B13a, DEC-111). Import ONCE in phpMyAdmin,',
            '-- after schema.sql + seed.sql (or the B13a upgrade). Nothing is public until an admin publishes it. Stops with an',
            '-- error if an article with the same web address already exists.',
            'SET NAMES utf8mb4;', 'START TRANSACTION;'];
        $made = 0;
        foreach ($rows as $r) {
            if (BlogPost::where('slug', $r['slug'])->exists()) {
                $this->line("Skipped (already there): {$r['slug']}");
            } else {
                DB::transaction(function () use ($r) {
                    $p = new BlogPost(['title' => $r['title'], 'summary' => $r['summary'], 'body' => ArticleText::fromBlocks($r['body']),
                        'blog_category_id' => BlogCategory::where('slug', Str::slug($r['category']))->value('id')]);
                    $p->slug = $r['slug'];
                    $p->status = 'draft';
                    $p->save();
                    $p->tags()->sync(Tag::idsFor($r['tags']));
                });
                $made++;
            }
            $sql = array_merge($sql, $this->sqlFor($r));
        }
        $sql[] = 'COMMIT;';
        if ($export = $this->option('export')) {
            File::ensureDirectoryExists($export);
            File::put(rtrim($export, '/').'/insights-drafts.sql', implode("\n", $sql)."\n");
            $this->info('Wrote '.rtrim($export, '/').'/insights-drafts.sql');
        }
        $this->info("Imported {$made} article(s) as drafts.");

        return self::SUCCESS;
    }

    /** Lookups by slug, so the file works whatever ids the server's database has. */
    private function sqlFor(array $r): array
    {
        $q = fn (?string $v) => $v === null ? 'NULL' : DB::getPdo()->quote($v);
        $cat = Str::slug($r['category']);
        $out = ["INSERT INTO `blog_posts` (`blog_category_id`, `slug`, `title`, `summary`, `body`, `status`, `created_at`, `updated_at`) SELECT (SELECT `id` FROM `blog_categories` WHERE `slug` = {$q($cat)}), {$q($r['slug'])}, {$q($r['title'])}, {$q($r['summary'])}, {$q(ArticleText::fromBlocks($r['body']))}, 'draft', NOW(), NOW();"];
        foreach ($r['tags'] as $tag) {
            $slug = Str::slug($tag);
            $out[] = "INSERT IGNORE INTO `tags` (`name`, `slug`, `created_at`, `updated_at`) VALUES ({$q(mb_substr($tag, 0, 60))}, {$q($slug)}, NOW(), NOW());";
            $out[] = "INSERT INTO `post_tag` (`blog_post_id`, `tag_id`) SELECT (SELECT `id` FROM `blog_posts` WHERE `slug` = {$q($r['slug'])}), (SELECT `id` FROM `tags` WHERE `slug` = {$q($slug)});";
        }

        return $out;
    }
}
