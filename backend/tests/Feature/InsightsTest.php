<?php

namespace Tests\Feature;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\User;
use App\Support\ArticleText;
use Database\Seeders\BlogCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Insights management (B13a; DEC-028, DEC-079, DEC-110, DEC-111). */
class InsightsTest extends TestCase
{
    use RefreshDatabase;

    private const BODY = "Intro paragraph line one\ncontinues here.\n\n## Check the lease\n- Rent amount\n- Deposit\n\n<script>alert(1)</script> stays text.";

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(BlogCategorySeeder::class);
        Storage::fake('uploads');
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'status' => 'active'])->save();

        return $u;
    }

    private function article(array $over = []): array
    {
        return array_merge(['title' => 'What to check before renting', 'blog_category_id' => BlogCategory::where('slug', 'renting-and-leasing')->value('id'),
            'tags' => 'Renting, Tenants, renting, Dar es Salaam', 'summary' => 'A practical checklist.', 'body' => self::BODY], $over);
    }

    public function test_simple_editor_blocks_and_read_time(): void
    {
        $this->assertSame([
            ['p' => 'Intro paragraph line one continues here.'],
            ['h' => 'Check the lease'],
            ['list' => ['Rent amount', 'Deposit']],
            ['p' => '<script>alert(1)</script> stays text.'],
        ], ArticleText::toBlocks(self::BODY));
        $this->assertSame(1, ArticleText::readMinutes('short'));
        $this->assertSame(3, ArticleText::readMinutes(str_repeat('word ', 450)));
    }

    public function test_admin_writes_a_draft_that_stays_off_the_site(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/insights', $this->article())->assertRedirect();
        $p = BlogPost::sole();
        $this->assertSame(['draft', 'what-to-check-before-renting'], [$p->status, $p->slug]);
        $this->assertSame(['Renting', 'Tenants', 'Dar es Salaam'], $p->tags->pluck('name')->all()); // duplicates merged
        $this->get('/admin/insights')->assertOk()->assertSee('What to check before renting');
        $this->get("/admin/insights/{$p->id}/preview")->assertOk()->assertSee('Check the lease')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>alert', false);
        $this->getJson('/api/insights')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/insights/{$p->slug}")->assertNotFound();
    }

    public function test_publish_now_and_the_api(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/insights', $this->article());
        $p = BlogPost::sole();
        $this->post("/admin/insights/{$p->id}/publish", ['when' => 'now'])->assertRedirect()->assertSessionHas('status');
        $this->assertSame('published', $p->fresh()->currentStatus());

        $this->getJson('/api/insights')->assertOk()->assertJsonPath('data.0.slug', $p->slug)
            ->assertJsonPath('data.0.category.slug', 'renting-and-leasing')->assertJsonPath('data.0.cover', null)->assertJsonMissingPath('data.0.body');
        $this->getJson("/api/insights/{$p->slug}")->assertOk()
            ->assertJsonPath('article.body.1', ['h' => 'Check the lease'])->assertJsonPath('article.readMins', 1)->assertJsonPath('article.tags.0', 'Renting');
        $this->getJson('/api/insights?category=renting-and-leasing')->assertJsonCount(1, 'data');
        $this->getJson('/api/insights?category=home-and-lifestyle')->assertJsonCount(0, 'data');
        $this->getJson('/api/insights?tag=tenants')->assertJsonCount(1, 'data');
        $this->getJson('/api/insights/categories')->assertJsonPath('data.2', ['name' => 'Renting and Leasing', 'slug' => 'renting-and-leasing', 'count' => 1]);

        // the web address is fixed once it has been on the site
        $this->put("/admin/insights/{$p->id}", $this->article(['title' => 'A brand new title']));
        $this->assertSame('what-to-check-before-renting', $p->fresh()->slug);
    }

    public function test_publishing_needs_category_summary_and_text(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/insights', ['title' => 'Only a title so far']);
        $p = BlogPost::sole();
        $this->post("/admin/insights/{$p->id}/publish", ['when' => 'now'])->assertSessionHasErrors('publish');
        $this->assertSame('draft', $p->fresh()->status);
    }

    public function test_scheduled_article_goes_live_on_its_own(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/insights', $this->article());
        $p = BlogPost::sole();
        $this->post("/admin/insights/{$p->id}/publish", ['when' => 'schedule', 'publish_at' => now()->subHour()->format('Y-m-d\TH:i')])->assertSessionHasErrors('publish_at');
        $at = now()->timezone(config('app.timezone'))->addDays(2)->setTime(9, 0);
        $this->post("/admin/insights/{$p->id}/publish", ['when' => 'schedule', 'publish_at' => $at->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
        $this->assertSame('scheduled', $p->fresh()->currentStatus());
        $this->getJson('/api/insights')->assertJsonCount(0, 'data');
        $this->get('/admin/insights?status=scheduled')->assertSee('What to check before renting');

        $this->travelTo($at->copy()->addMinute());
        $this->assertSame('published', $p->fresh()->currentStatus());
        $this->getJson('/api/insights')->assertJsonCount(1, 'data');
        $this->get('/admin/insights?status=published')->assertSee('What to check before renting');
    }

    public function test_archive_and_back_to_draft(): void
    {
        $this->actingAs($this->user('super_admin'))->post('/admin/insights', $this->article());
        $p = BlogPost::sole();
        $this->post("/admin/insights/{$p->id}/publish", ['when' => 'now']);
        $published = $p->fresh()->published_at;
        $this->post("/admin/insights/{$p->id}/archive")->assertRedirect();
        $this->getJson('/api/insights')->assertJsonCount(0, 'data');
        $this->post("/admin/insights/{$p->id}/draft");
        $this->assertSame('draft', $p->fresh()->status);
        $this->travel(1)->days();
        $this->post("/admin/insights/{$p->id}/publish", ['when' => 'now']);
        $this->assertEquals($published, $p->fresh()->published_at); // keeps its original date
        $this->assertSame(1, DB::table('activity_log')->where('action', 'insight.archived')->count());
    }

    public function test_cover_photo_upload_and_removal(): void
    {
        $this->actingAs($this->user('admin'))->post('/admin/insights', $this->article(['cover' => UploadedFile::fake()->image('cover.jpg', 2000, 1200)]))->assertSessionHasNoErrors();
        $p = BlogPost::sole();
        Storage::disk('uploads')->assertExists($p->cover_path);
        Storage::disk('uploads')->assertExists(str_replace('-1600.webp', '-800.webp', $p->cover_path));
        $old = $p->cover_path;
        $this->put("/admin/insights/{$p->id}", $this->article(['remove_cover' => '1']));
        $this->assertNull($p->fresh()->cover_path);
        Storage::disk('uploads')->assertMissing($old);
        $this->put("/admin/insights/{$p->id}", $this->article(['cover' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('cover');
    }

    public function test_permissions_and_permanent_delete(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/insights', $this->article());
        $p = BlogPost::sole();
        $this->delete("/admin/insights/{$p->id}", ['confirm' => '1'])->assertForbidden(); // admins never delete
        $this->flushSession();
        foreach (['agent', 'client'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/insights')->assertForbidden();
            $this->post('/admin/insights', $this->article())->assertForbidden();
            $this->flushSession();
        }
        $super = $this->user('super_admin');
        $this->actingAs($super)->delete("/admin/insights/{$p->id}")->assertSessionHasErrors('confirm');
        $this->delete("/admin/insights/{$p->id}", ['confirm' => '1'])->assertRedirect('/admin/insights');
        $this->assertModelMissing($p);
        $this->assertSame(0, DB::table('post_tag')->count());
    }

    public function test_categories_in_lists_and_switched_off_ones(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->get('/admin/lists/insight-categories')->assertOk()->assertSee('Home and Lifestyle');
        $this->post('/admin/lists/insight-categories', ['name' => 'Legal Updates'])->assertSessionHasNoErrors();
        $this->post('/admin/lists/insight-categories', ['name' => 'Legal Updates'])->assertSessionHasErrors('name');
        $cat = BlogCategory::where('slug', 'legal-updates')->sole();
        $this->put("/admin/lists/insight-categories/{$cat->id}", ['name' => 'Legal Updates'])->assertSessionHasNoErrors(); // switched off
        $this->assertFalse($cat->fresh()->is_active);
        $this->post('/admin/insights', $this->article(['blog_category_id' => $cat->id]))->assertSessionHasErrors('blog_category_id');
        $this->getJson('/api/insights/categories')->assertJsonMissing(['slug' => 'legal-updates']);
    }

    public function test_import_current_articles_as_drafts(): void
    {
        $this->artisan('insights:import-drafts')->expectsOutput('Imported 6 article(s) as drafts.')->assertSuccessful();
        $this->assertSame(6, BlogPost::where('status', 'draft')->whereNotNull('blog_category_id')->count());
        $this->getJson('/api/insights')->assertJsonCount(0, 'data');
        $this->artisan('insights:import-drafts')->expectsOutput('Imported 0 article(s) as drafts.');
    }
}
