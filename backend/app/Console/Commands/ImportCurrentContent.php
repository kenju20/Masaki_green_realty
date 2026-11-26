<?php

namespace App\Console\Commands;

use App\Models\Faq;
use App\Models\FaqGroup;
use App\Models\Page;
use App\Models\TeamMember;
use App\Support\ArticleText;
use App\Support\ImageProcessor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Imports the website's current FAQ, legal pages (Privacy, Terms, Cookies) and team into the admin
 * (B13b, DEC-112), word for word, from database/data/current-content.json (exported from
 * src/data/faqs.js, legal.js and company.js). Team photos come from src/assets/team. Runs on the
 * developer's machine (no SSH); with --export it writes content.sql and uploads/team/ for the server.
 */
class ImportCurrentContent extends Command
{
    protected $signature = 'content:import-current
        {--photos= : Folder with the team photos (default: ../src/assets/team)}
        {--export= : Also write content.sql and copy the team photos into this folder}';

    protected $description = 'Import the current FAQ, legal pages and team';

    public function handle(): int
    {
        $data = json_decode(File::get(database_path('data/current-content.json')), true);
        $photoDir = $this->option('photos') ?: base_path('../src/assets/team');
        if (FaqGroup::exists() || Page::whereIn('key', array_keys(Page::LEGAL))->whereHas('translations')->exists() || TeamMember::exists()) {
            $this->error('There is already FAQ, legal page or team content. Nothing imported.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($data, $photoDir) {
            foreach ($data['faq'] as $gi => $g) {
                $group = new FaqGroup(['name' => $g['group'], 'note' => $g['note'], 'sort_order' => $gi + 1]);
                $group->is_active = true;
                $group->save();
                foreach ($g['items'] as $i => $item) {
                    $f = new Faq(['faq_group_id' => $group->id, 'question' => $item['q'], 'answer' => $item['a'], 'sort_order' => $i + 1]);
                    $f->is_published = true;
                    $f->save();
                }
            }
            foreach ($data['legal'] as $key => $p) {
                $page = Page::firstOrCreate(['key' => $key]);
                $page->show_draft_notice = true;
                $page->save();
                $page->translations()->create(['locale' => 'en', 'title' => $p['title'], 'content' => self::pageContent($p)]);
            }
            foreach ($data['team'] as $i => $t) {
                $m = new TeamMember(['name' => $t['name'], 'title' => $t['role'], 'bio' => implode("\n\n", $t['bio']), 'sort_order' => $i + 1]);
                $m->is_published = true;
                $src = "{$photoDir}/{$t['slug']}-800.webp";
                if (is_file($src)) {
                    $m->photo_path = ImageProcessor::store($src, 'team', TeamMember::PHOTO_SIZES, $t['slug'])['path'];
                }
                $m->save();
            }
        });
        $this->info(sprintf('Imported %d FAQ groups, %d questions, %d legal pages and %d team members.',
            count($data['faq']), array_sum(array_map(fn ($g) => count($g['items']), $data['faq'])), count($data['legal']), count($data['team'])));

        if ($export = $this->option('export')) {
            $this->export(rtrim($export, '/'));
        }

        return self::SUCCESS;
    }

    /** Legal body items (strings and {list}) → the simple editor format. */
    public static function pageContent(array $p): array
    {
        return [
            'intro' => $p['intro'],
            'updated' => $p['updated'],
            'sections' => array_map(fn ($s) => ['title' => $s['title'], 'body' => ArticleText::fromBlocks(array_map(fn ($b) => is_string($b) ? ['p' => $b] : $b, $s['body']))], $p['sections']),
        ];
    }

    private function export(string $dir): void
    {
        $q = fn ($v) => $v === null ? 'NULL' : DB::getPdo()->quote((string) $v);
        $sql = ['-- Masaki Green Realty: the current FAQ, legal pages and team (B13b, DEC-112). Import ONCE in phpMyAdmin,',
            '-- after schema.sql + seed.sql (or the B13b upgrade). Also upload the "team" folder into public_html/uploads.',
            '-- Stops with an error if the legal pages already exist.',
            'SET NAMES utf8mb4;', 'START TRANSACTION;'];
        foreach (FaqGroup::orderBy('sort_order')->get() as $g) {
            $sql[] = "INSERT INTO `faq_groups` (`name`, `note`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES ({$q($g->name)}, {$q($g->note)}, {$g->sort_order}, 1, NOW(), NOW());";
            foreach ($g->faqs as $f) {
                $sql[] = "INSERT INTO `faqs` (`faq_group_id`, `question`, `answer`, `sort_order`, `is_published`, `created_at`, `updated_at`) SELECT (SELECT `id` FROM `faq_groups` WHERE `name` = {$q($g->name)} LIMIT 1), {$q($f->question)}, {$q($f->answer)}, {$f->sort_order}, 1, NOW(), NOW();";
            }
        }
        foreach (Page::with('translations')->whereIn('key', array_keys(Page::LEGAL))->get() as $p) {
            $t = $p->text('en');
            $sql[] = "INSERT INTO `pages` (`key`, `show_draft_notice`, `created_at`, `updated_at`) VALUES ({$q($p->key)}, 1, NOW(), NOW());";
            $sql[] = "INSERT INTO `page_translations` (`page_id`, `locale`, `title`, `content`, `is_machine_translated`, `created_at`, `updated_at`) SELECT (SELECT `id` FROM `pages` WHERE `key` = {$q($p->key)}), 'en', {$q($t->title)}, {$q(json_encode($t->content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))}, 0, NOW(), NOW();";
        }
        File::ensureDirectoryExists("{$dir}/uploads/team");
        foreach (TeamMember::orderBy('sort_order')->get() as $m) {
            $sql[] = "INSERT INTO `team_members` (`name`, `title`, `bio`, `photo_path`, `sort_order`, `is_published`, `created_at`, `updated_at`) VALUES ({$q($m->name)}, {$q($m->title)}, {$q($m->bio)}, {$q($m->photo_path)}, {$m->sort_order}, 1, NOW(), NOW());";
            foreach ($m->photo_path ? TeamMember::PHOTO_SIZES : [] as $w) {
                $path = ImageProcessor::sizePath($m->photo_path, $w);
                File::put("{$dir}/uploads/{$path}", Storage::disk('uploads')->get($path));
            }
        }
        $sql[] = 'COMMIT;';
        File::put("{$dir}/content.sql", implode("\n", $sql)."\n");
        $this->info("Wrote {$dir}/content.sql and {$dir}/uploads/team/");
    }
}
