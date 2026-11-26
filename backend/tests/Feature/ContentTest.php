<?php

namespace Tests\Feature;

use App\Models\Faq;
use App\Models\FaqGroup;
use App\Models\Page;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** FAQ, legal pages and team (B13b; DEC-028, DEC-110, DEC-112). */
class ContentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'status' => 'active'])->save();

        return $u;
    }

    private function importCurrent(): void
    {
        $this->artisan('content:import-current')->assertSuccessful();
    }

    public function test_import_matches_the_website_text_and_runs_once(): void
    {
        $this->artisan('content:import-current')->expectsOutput('Imported 6 FAQ groups, 28 questions, 3 legal pages and 2 team members.')->assertSuccessful();
        $d = json_decode(file_get_contents(database_path('data/current-content.json')), true);
        $faq = $this->getJson('/api/faq')->assertOk()->json('data');
        $this->assertSame(array_map(fn ($g) => ['group' => $g['group'], 'note' => $g['note'], 'items' => array_map(fn ($i) => $i['q'], $g['items'])], $d['faq']),
            array_map(fn ($g) => ['group' => $g['group'], 'note' => $g['note'], 'items' => array_column($g['items'], 'q')], $faq));
        $this->assertSame($d['faq'][0]['items'][0]['a'], $faq[0]['items'][0]['a']);
        $privacy = $this->getJson('/api/pages/privacy')->assertOk()->json('page');
        $this->assertSame([$d['legal']['privacy']['title'], 11, true, '2026-11-26'], [$privacy['title'], count($privacy['sections']), $privacy['draft_notice'], $privacy['updated']]);
        $this->assertSame(['p' => 'We collect only what we need:'], $privacy['sections'][1]['body'][0]);
        $this->assertArrayHasKey('list', $privacy['sections'][1]['body'][1]);
        $team = $this->getJson('/api/team')->assertOk()->json('data');
        $this->assertSame(['Ms. Joy Samuel Massawe', 'Real Estate Practitioner', 3], [$team[0]['name'], $team[0]['role'], count($team[0]['bio'])]);
        $this->assertNotNull($team[0]['photo']);
        Storage::disk('uploads')->assertExists('team/joy-massawe-400.webp');

        $this->artisan('content:import-current')->assertFailed(); // never twice
        $this->assertSame(28, Faq::count());
    }

    public function test_faq_admin_groups_questions_order_and_hiding(): void
    {
        $this->importCurrent();
        $admin = $this->user('admin');
        $group = FaqGroup::where('name', 'Renting')->sole();
        $this->actingAs($admin)->get('/admin/faq')->assertOk()->assertSee('Buying in Tanzania')->assertSee('Which currency do I pay in?');
        $this->post('/admin/faq', ['faq_group_id' => $group->id, 'question' => 'Can I pay rent monthly?', 'answer' => "Usually yes.\n\n- Monthly\n- Yearly", 'sort_order' => 0, 'is_published' => '1'])->assertRedirect('/admin/faq');
        $items = collect($this->getJson('/api/faq')->json('data'))->firstWhere('group', 'Renting')['items'];
        $this->assertSame('Can I pay rent monthly?', $items[0]['q']); // order 0 comes first
        $this->assertSame("Usually yes.\n\n• Monthly\n• Yearly", $items[0]['a']);
        $this->assertSame(['list' => ['Monthly', 'Yearly']], $items[0]['blocks'][1]);

        $faq = Faq::where('question', 'Can I pay rent monthly?')->sole();
        $this->put("/admin/faq/{$faq->id}", ['faq_group_id' => $group->id, 'question' => $faq->question, 'answer' => $faq->answer])->assertRedirect(); // unticked = hidden
        $this->assertNotContains('Can I pay rent monthly?', array_column(collect($this->getJson('/api/faq')->json('data'))->firstWhere('group', 'Renting')['items'], 'q'));

        $this->put("/admin/faq/groups/{$group->id}", ['name' => 'Renting', 'note' => 'A note', 'sort_order' => 3])->assertRedirect(); // unticked = hidden group
        $this->assertNull(collect($this->getJson('/api/faq')->json('data'))->firstWhere('group', 'Renting'));
        $this->post('/admin/faq/groups', ['name' => 'Renting'])->assertSessionHasErrors('name');
        $this->post('/admin/faq', ['faq_group_id' => $group->id, 'question' => 'Hi', 'answer' => ''])->assertSessionHasErrors(['question', 'answer']);
        $this->assertSame(2, DB::table('activity_log')->where('action', 'like', 'faq.%updated')->count());
    }

    public function test_legal_pages_super_admin_only_with_sections_date_and_notice(): void
    {
        $this->importCurrent();
        foreach (['admin', 'agent'] as $role) {
            $this->actingAs($this->user($role))->get('/admin/legal/privacy')->assertForbidden();
            $this->flushSession();
        }
        $super = $this->user('super_admin');
        $this->travelTo(now()->setDate(2026, 12, 3));
        $this->actingAs($super)->get('/admin/legal')->assertOk()->assertSee('Shown (draft)');
        $this->get('/admin/legal/cookies')->assertOk()->assertSee('What this website stores');
        $this->put('/admin/legal/cookies', [
            'title' => 'Cookies and Browser Storage', 'intro' => 'What this website stores.',
            'sections' => [
                ['title' => 'Managing storage', 'body' => 'Clear it in your browser.', 'order' => 2],
                ['title' => 'What this website stores', 'body' => "- Saved properties\n- Comparison", 'order' => 1],
                ['title' => '', 'body' => '', 'order' => 3], // empty slot: ignored
            ],
            // show_draft_notice unticked: lawyer approved
        ])->assertRedirect('/admin/legal/cookies');
        $page = $this->getJson('/api/pages/cookies')->json('page');
        $this->assertSame(['What this website stores', 'Managing storage'], array_column($page['sections'], 'title'));
        $this->assertSame(['list' => ['Saved properties', 'Comparison']], $page['sections'][0]['body'][0]);
        $this->assertSame(['2026-12-03', false], [$page['updated'], $page['draft_notice']]);
        $this->assertSame($super->id, Page::where('key', 'cookies')->value('updated_by'));

        $this->put('/admin/legal/cookies', ['title' => 'Cookies', 'sections' => [['title' => '', 'body' => 'Text without a heading']]])->assertSessionHasErrors('sections.0.title');
        $this->get('/admin/legal/about')->assertNotFound();
        $this->getJson('/api/pages/home')->assertNotFound();
    }

    public function test_team_photo_order_hiding_and_super_admin_delete(): void
    {
        $this->importCurrent();
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/team', ['name' => 'Ms. New Person', 'bio' => "First paragraph.\n\nSecond.", 'sort_order' => 0, 'is_published' => '1',
            'photo' => UploadedFile::fake()->image('p.jpg', 900, 900)])->assertRedirect('/admin/team');
        $team = $this->getJson('/api/team')->json('data');
        $this->assertSame(['Ms. New Person', ['First paragraph.', 'Second.']], [$team[0]['name'], $team[0]['bio']]);
        $m = TeamMember::where('name', 'Ms. New Person')->sole();
        Storage::disk('uploads')->assertExists($m->photo_path);

        $this->put("/admin/team/{$m->id}", ['name' => $m->name, 'bio' => $m->bio])->assertRedirect(); // unticked = hidden
        $this->assertNotContains('Ms. New Person', array_column($this->getJson('/api/team')->json('data'), 'name'));
        $this->delete("/admin/team/{$m->id}", ['confirm' => '1'])->assertForbidden(); // admins never delete

        $this->flushSession();
        $this->actingAs($this->user('super_admin'))->delete("/admin/team/{$m->id}")->assertSessionHasErrors('confirm');
        $path = $m->photo_path;
        $this->delete("/admin/team/{$m->id}", ['confirm' => '1'])->assertRedirect('/admin/team');
        $this->assertModelMissing($m);
        Storage::disk('uploads')->assertMissing($path);

        $this->flushSession();
        $this->actingAs($this->user('agent'))->get('/admin/team')->assertForbidden();
        $this->get('/admin/faq')->assertForbidden();
    }
}
