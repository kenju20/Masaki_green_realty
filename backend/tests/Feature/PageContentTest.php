<?php

namespace Tests\Feature;

use App\Http\Controllers\SpaController;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use Database\Seeders\BlogCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pages sent with their database content inside (F26a; DEC-111, DEC-112). */
class PageContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        $this->seed(BlogCategorySeeder::class);
        SpaController::$base = sys_get_temp_dir().'/mgr-spa-f26-'.bin2hex(random_bytes(4));
        mkdir(SpaController::$base.'/pages', 0755, true);
        file_put_contents(SpaController::shellPath(), '<!doctype html><html><head><title>shell</title></head><body><div id="root"></div></body></html>');
        file_put_contents(SpaController::$base.'/pages/about.html', '<!doctype html><html><head><title>About</title></head><body><div id="root">pre</div></body></html>');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(SpaController::$base);
        SpaController::$base = null;
        parent::tearDown();
    }

    private function data(string $html): array
    {
        $this->assertSame(1, preg_match('#<script nonce="[A-Za-z0-9+/=]+">window\.__MGR_DATA__=(.*?)</script>#s', $html, $m), 'embedded data missing');

        return json_decode($m[1], true);
    }

    private function publish(string $title, array $over = []): BlogPost
    {
        $p = new BlogPost(array_merge(['title' => $title, 'summary' => 'Summary', 'body' => "Hello.\n\n## Part\n- one", 'blog_category_id' => BlogCategory::value('id')], $over));
        $p->slug = BlogPost::uniqueSlug($title);
        $p->status = 'published';
        $p->published_at = now()->subDay();
        $p->save();

        return $p;
    }

    public function test_content_pages_arrive_with_their_content(): void
    {
        $this->artisan('content:import-current')->assertSuccessful();
        $faq = $this->data($this->get('/faq')->assertOk()->getContent());
        $this->assertSame('Working with us', $faq['/faq?']['data'][0]['group']);
        $privacy = $this->data($this->get('/privacy')->assertOk()->getContent());
        $this->assertSame('Privacy Policy', $privacy['/pages/privacy?']['page']['title']);
        $about = $this->get('/about')->assertOk()->getContent();
        $this->assertStringContainsString('<div id="root">pre</div>', $about); // still the pre-rendered page
        $this->assertSame('Ms. Joy Samuel Massawe', $this->data($about)['/team?']['data'][0]['name']);
    }

    public function test_insights_pages_and_unpublished_articles(): void
    {
        $live = $this->publish('A published guide');
        $draft = $this->publish('A draft guide');
        $draft->forceFill(['status' => 'draft'])->save();
        $later = $this->publish('A scheduled guide');
        $later->forceFill(['status' => 'scheduled', 'published_at' => now()->addDay()])->save();

        $list = $this->data($this->get('/insights')->assertOk()->getContent())['/insights?per_page=50']['data'];
        $this->assertSame(['a-published-guide'], array_column($list, 'slug'));
        $home = $this->data($this->get('/')->assertOk()->getContent());
        $this->assertCount(1, $home['/insights?per_page=3']['data']);

        $one = $this->data($this->get('/insights/a-published-guide')->assertOk()->getContent());
        $this->assertSame(['p' => 'Hello.'], $one['/insights/a-published-guide?']['article']['body'][0]);
        foreach (['a-draft-guide', 'a-scheduled-guide', 'no-such-article'] as $slug) {
            $this->get("/insights/{$slug}")->assertNotFound();
        }
    }

    public function test_embedded_content_cannot_break_out_of_the_script(): void
    {
        $this->publish('Guide </script><script>alert(1)</script>', ['summary' => "It's \"quoted\" & <b>bold</b>"]);
        $html = $this->get('/insights')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<script nonce=')); // only our data script (with this page's nonce, B18)
        $this->assertSame(0, substr_count($html, '<script>'));
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('Guide </script><script>alert(1)</script>', $this->data($html)['/insights?per_page=50']['data'][0]['title']);
    }

    public function test_no_legal_page_yet_sends_the_page_without_its_text(): void
    {
        $data = $this->data($this->get('/terms')->assertOk()->getContent());
        $this->assertArrayNotHasKey('/pages/terms?', $data);
        $this->assertArrayHasKey('/settings?', $data);
    }

    public function test_every_page_carries_the_company_details_from_settings(): void
    {
        $this->seed(\Database\Seeders\SettingSeeder::class);
        \App\Models\Setting::put('phone', '+255 700 111 222');
        \App\Models\Setting::put('social_links', ['facebook' => 'https://www.facebook.com/example', 'instagram' => null, 'x' => null, 'linkedin' => null], 'json');
        \App\Models\Setting::applyToConfig();
        foreach (['/', '/about', '/contact', '/properties', '/faq', '/insights', '/account/login', '/compare'] as $path) {
            $company = $this->data($this->get($path)->getContent())['/settings?']['company'];
            $this->assertSame('+255 700 111 222', $company['phone'], $path);
            $this->assertSame(['facebook' => 'https://www.facebook.com/example'], $company['social'], $path);
        }
        // pages that aren't the website get no data
        $this->get('/no-such-page')->assertNotFound()->assertDontSee('__MGR_DATA__', false);
    }
}
