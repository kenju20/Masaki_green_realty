<?php

namespace Tests\Feature;

use App\Models\Amenity;
use App\Models\Category;
use App\Models\Location;
use App\Models\PriceDisplayOption;
use App\Models\Property;
use App\Models\PropertyImage;
use App\Models\User;
use App\Support\UploadLimits;
use Database\Seeders\AmenitySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\PriceDisplayOptionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Listing photos and videos, disk usage, the real-listings import (B6; DEC-091, DEC-093, DEC-094). */
class ListingMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('uploads');
        // The live site's PHP limits (B22), so the tests don't depend on this computer's php.ini
        UploadLimits::$fakeIni = ['upload_max_filesize' => '256M', 'post_max_size' => '260M'];
        $this->seed([CategorySeeder::class, LocationSeeder::class, AmenitySeeder::class, PriceDisplayOptionSeeder::class]);
    }

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => $role, 'status' => 'active'])->save();

        return $u;
    }

    private function listing(?User $agent, string $publication = 'draft'): Property
    {
        $p = Property::createWith([
            'category_id' => Category::where('slug', 'residential')->value('id'),
            'location_id' => Location::where('area', 'Masaki')->value('id'),
            'transaction' => 'sale', 'price' => 100, 'currency' => 'USD', 'availability' => 'available',
            'price_display_option_id' => PriceDisplayOption::where('code', 'fixed')->value('id'),
        ], ['title' => 'Sea View Villa'], [], $agent, $agent ?? $this->user('admin'), $publication);
        if ($publication === 'published') {
            $p->forceFill(['published_at' => now()])->save();
        }

        return $p;
    }

    private function dims(string $path): array
    {
        return array_slice(getimagesizefromstring(Storage::disk('uploads')->get($path)), 0, 2);
    }

    private function mp4(string $name = 'tour.mp4', int $kb = 0): UploadedFile
    {
        $bytes = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", max(0, $kb * 1024 - 24));
        $tmp = tempnam(sys_get_temp_dir(), 'vid');
        file_put_contents($tmp, $bytes);
        $this->tempFiles[] = $tmp; // removed after the test (one is 100 MB)

        return new UploadedFile($tmp, $name, 'video/mp4', null, true);
    }

    /** @var list<string> */
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $f) {
            @unlink($f);
        }
        UploadLimits::$fakeIni = null;
        parent::tearDown();
    }

    public function test_photos_become_webp_in_two_sizes_never_enlarged_with_the_first_as_cover(): void
    {
        $agent = $this->user('agent');
        $p = $this->listing($agent);
        $this->actingAs($agent)->post("/agent/listings/{$p->id}/photos", ['photos' => [
            UploadedFile::fake()->image('big.jpg', 2400, 1600),
            UploadedFile::fake()->image('small.png', 600, 400),
        ]])->assertRedirect();

        [$big, $small] = $p->images()->get()->all();
        $this->assertTrue($big->is_cover);
        $this->assertFalse($small->is_cover);
        $this->assertSame([1, 2], [$big->sort_order, $small->sort_order]);
        $this->assertSame('Sea View Villa', $big->alt);
        $this->assertMatchesRegularExpression('#^properties/mgr-0009/[a-z0-9]{20}-1600\.webp$#', $big->path);
        $this->assertSame([1600, 1067], $this->dims($big->path));
        $this->assertSame([800, 533], $this->dims(str_replace('-1600', '-800', $big->path)));
        $this->assertSame([1600, 1067], [$big->width, $big->height]);
        // a small photo is never enlarged, but both files exist
        $this->assertSame([600, 400], $this->dims($small->path));
        $this->assertSame([600, 400], $this->dims(str_replace('-1600', '-800', $small->path)));
        $this->assertSame('image/webp', getimagesizefromstring(Storage::disk('uploads')->get($big->path))['mime']);
        $this->assertDatabaseHas('activity_log', ['action' => 'property.photos_added', 'subject_id' => $p->id]);
    }

    public function test_photo_type_size_and_count_limits(): void
    {
        $admin = $this->user('admin');
        $p = $this->listing(null);
        $this->actingAs($admin);
        $this->post("/admin/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')]])->assertSessionHasErrors('photos.0');
        $this->post("/admin/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('huge.jpg')->size(16000)]])->assertSessionHasErrors('photos.0');
        $this->post("/admin/listings/{$p->id}/photos", ['photos' => array_fill(0, 16, UploadedFile::fake()->image('x.jpg'))])->assertSessionHasErrors('photos');

        for ($i = 0; $i < 29; $i++) {
            $img = new PropertyImage;
            $img->forceFill(['path' => "properties/x/{$i}-1600.webp", 'sort_order' => $i + 1]);
            $p->images()->save($img);
        }
        $this->post("/admin/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]])->assertSessionHasErrors('photos');
        $this->post("/admin/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('a.jpg')]])->assertSessionHasNoErrors();
        $this->assertSame(30, $p->images()->count());
    }

    public function test_cover_order_text_and_delete(): void
    {
        $admin = $this->user('admin');
        $p = $this->listing(null);
        $this->actingAs($admin)->post("/admin/listings/{$p->id}/photos", ['photos' => [
            UploadedFile::fake()->image('1.jpg'), UploadedFile::fake()->image('2.jpg'), UploadedFile::fake()->image('3.jpg'),
        ]]);
        [$a, $b, $c] = $p->images()->get()->all();

        $this->post("/admin/listings/{$p->id}/photos/{$c->id}/cover")->assertRedirect();
        $this->assertSame([$c->id], $p->images()->where('is_cover', true)->pluck('id')->all());

        $this->post("/admin/listings/{$p->id}/photos/{$c->id}/move", ['direction' => 'up']);
        $this->assertSame([$a->id, $c->id, $b->id], $p->images()->pluck('id')->all());
        $this->post("/admin/listings/{$p->id}/photos/{$a->id}/move", ['direction' => 'up']); // already first: no change
        $this->post("/admin/listings/{$p->id}/photos/{$a->id}/move", ['direction' => 'down']);
        $this->assertSame([$c->id, $a->id, $b->id], $p->images()->pluck('id')->all());

        $this->put("/admin/listings/{$p->id}/photos/{$a->id}", ['caption' => 'Garden view', 'alt' => ''])->assertRedirect();
        $a->refresh();
        $this->assertSame(['Garden view', 'Sea View Villa'], [$a->caption, $a->alt]);

        $this->delete("/admin/listings/{$p->id}/photos/{$c->id}")->assertRedirect();
        Storage::disk('uploads')->assertMissing($c->path);
        Storage::disk('uploads')->assertMissing(str_replace('-1600', '-800', $c->path));
        $this->assertSame($a->id, $p->images()->where('is_cover', true)->value('id')); // next photo becomes the cover
    }

    public function test_videos_are_stored_as_uploaded_within_the_limits(): void
    {
        $admin = $this->user('admin');
        $p = $this->listing(null);
        $this->actingAs($admin);
        $this->post("/admin/listings/{$p->id}/videos", ['video' => $this->mp4(), 'caption' => 'Walk-through'])->assertSessionHasNoErrors();
        $v = $p->videos()->sole();
        $this->assertSame(['video/mp4', 'Walk-through'], [$v->mime, $v->caption]);
        $this->assertMatchesRegularExpression('#^properties/mgr-0009/videos/[a-z0-9]{20}\.mp4$#', $v->path);
        Storage::disk('uploads')->assertExists($v->path);

        $this->post("/admin/listings/{$p->id}/videos", ['video' => UploadedFile::fake()->image('not-video.jpg')])->assertSessionHasErrors('video');
        $this->post("/admin/listings/{$p->id}/videos", ['video' => $this->mp4('big.mp4', 102401)])->assertSessionHasErrors('video');
        $this->post("/admin/listings/{$p->id}/videos", ['video' => $this->mp4()]);
        $this->post("/admin/listings/{$p->id}/videos", ['video' => $this->mp4()]);
        $this->post("/admin/listings/{$p->id}/videos", ['video' => $this->mp4()])->assertSessionHasErrors('video'); // 4th
        $this->assertSame(3, $p->videos()->count());

        $this->delete("/admin/listings/{$p->id}/videos/{$v->id}")->assertRedirect();
        Storage::disk('uploads')->assertMissing($v->path);
    }

    public function test_agents_only_change_media_of_their_own_non_archived_listings(): void
    {
        $owner = $this->user('agent');
        $p = $this->listing($owner);
        $this->actingAs($owner)->post("/agent/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('1.jpg')]]);
        $photo = $p->images()->sole();

        $this->actingAs($this->user('agent'));
        $this->post("/agent/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('x.jpg')]])->assertNotFound();
        $this->delete("/agent/listings/{$p->id}/photos/{$photo->id}")->assertNotFound();
        $this->post("/agent/listings/{$p->id}/videos", ['video' => $this->mp4()])->assertNotFound();

        $other = $this->listing($owner);
        $this->actingAs($owner)->delete("/agent/listings/{$other->id}/photos/{$photo->id}")->assertNotFound(); // photo of another listing

        $p->forceFill(['publication' => 'archived'])->save();
        $this->post("/agent/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('x.jpg')]])->assertForbidden();
        $this->actingAs($this->user('client'))->post("/agent/listings/{$p->id}/photos", [])->assertForbidden();
        $this->assertSame(1, $p->images()->count());
    }

    public function test_an_agents_media_change_on_a_live_listing_sends_it_for_approval_but_an_admins_does_not(): void
    {
        $agent = $this->user('agent');
        $p = $this->listing($agent, 'published');
        $this->actingAs($this->user('admin'))->post("/admin/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('1.jpg')]]);
        $this->assertSame('published', $p->fresh()->publication);

        $photo = $p->images()->sole();
        $this->actingAs($agent)->put("/agent/listings/{$p->id}/photos/{$photo->id}", ['caption' => 'New'])->assertSessionHas('warning');
        $this->assertSame('pending_review', $p->fresh()->publication);
        $this->assertFalse(Property::public()->whereKey($p->id)->exists());
    }

    public function test_the_edit_pages_show_the_media_sections(): void
    {
        $agent = $this->user('agent');
        $p = $this->listing($agent);
        $this->actingAs($agent)->post("/agent/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('1.jpg')]]);
        $this->get("/agent/listings/{$p->id}/edit")->assertOk()->assertSee('Upload photos')->assertSee('Cover')->assertSee('Upload video');
        $this->actingAs($this->user('admin'))->get("/admin/listings/{$p->id}/edit")->assertOk()->assertSee('Upload photos');
    }

    public function test_uploads_from_the_progress_bar_form_get_json_and_the_next_page_shows_the_message(): void
    {
        // B22, DEC-125
        $admin = $this->user('admin');
        $p = $this->listing(null);
        $this->actingAs($admin);
        $this->postJson("/admin/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]])
            ->assertOk()->assertExactJson(['message' => '2 photos added.']);
        $this->get("/admin/listings/{$p->id}/edit")->assertOk()->assertSee('2 photos added.');

        $this->postJson("/admin/listings/{$p->id}/videos", ['video' => UploadedFile::fake()->create('tour.avi', 10, 'video/x-msvideo')])
            ->assertStatus(422)->assertJsonPath('errors.video.0', 'Videos must be MP4, WebM or MOV.');
        $this->postJson("/admin/listings/{$p->id}/videos", ['video' => $this->mp4()])->assertOk()->assertExactJson(['message' => 'Video added.']);
        $this->get("/admin/listings/{$p->id}/edit")->assertSee('Video added.');
        $this->postJson("/admin/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')]])
            ->assertStatus(422)->assertJsonPath('errors', fn ($e) => in_array('Photos must be JPG, PNG or WebP.', $e['photos.0'], true));

        // Without JavaScript the forms work as before
        $this->post("/admin/listings/{$p->id}/photos", ['photos' => [UploadedFile::fake()->image('c.jpg')]])->assertRedirect()->assertSessionHas('status', 'Photo added.');
    }

    public function test_the_edit_page_carries_the_effective_upload_limits(): void
    {
        $admin = $this->user('admin');
        $p = $this->listing(null);
        $this->actingAs($admin);
        $this->get("/admin/listings/{$p->id}/edit")->assertOk()
            ->assertSee('data-upload="photos" data-max-bytes="15728640" data-max-total="272629760" data-max-files="15"', false)
            ->assertSee('data-upload="video" data-max-bytes="104857600"', false)
            ->assertSee('up to 15 MB each')->assertSee('MP4, WebM or MOV, up to 100 MB.')
            ->assertDontSee("The server's upload limit");

        // A server whose PHP limit is lower: that number is used and the form says so
        UploadLimits::$fakeIni = ['upload_max_filesize' => '2M', 'post_max_size' => '8M'];
        $this->get("/admin/listings/{$p->id}/edit")->assertOk()
            ->assertSee('data-max-bytes="2097152" data-max-total="8388608"', false)
            ->assertSee("The server's upload limit is 2 MB (the website allows 100 MB).", false)
            ->assertSee("The server's upload limit is 2 MB (the website allows 15 MB).", false);
        $this->postJson("/admin/listings/{$p->id}/videos", ['video' => $this->mp4('tour.mp4', 3000)])
            ->assertStatus(422)->assertJsonPath('errors.video.0', 'Videos must be 2 MB or smaller.');

        // Room left in the listing limits the photos per upload
        for ($i = 0; $i < 25; $i++) {
            $img = new PropertyImage;
            $img->forceFill(['path' => "properties/x/{$i}-1600.webp", 'sort_order' => $i + 1]);
            $p->images()->save($img);
        }
        $this->get("/admin/listings/{$p->id}/edit")->assertSee('data-max-files="5"', false)->assertSee('and 5 at a time');
    }

    public function test_an_upload_larger_than_post_max_size_gets_a_plain_message_not_an_error_page(): void
    {
        $admin = $this->user('admin');
        $p = $this->listing(null);
        $edit = url("/admin/listings/{$p->id}/edit");
        $this->actingAs($admin);
        $huge = ['CONTENT_LENGTH' => (string) (20 * 1024 ** 3)];

        $this->withServerVariables($huge)->withHeader('Referer', $edit)
            ->post("/admin/listings/{$p->id}/videos")->assertRedirect($edit.'?upload_error=too_large');
        $this->withServerVariables($huge)->withHeader('Referer', $edit.'?upload_error=too_large#videos')
            ->post("/admin/listings/{$p->id}/videos")->assertRedirect($edit.'?upload_error=too_large');
        $this->withServerVariables($huge)->postJson("/admin/listings/{$p->id}/photos")
            ->assertStatus(413)->assertJsonPath('message', 'That upload was too large for the server (limit 260 MB in total), so nothing was saved.');
        $this->withServerVariables([])->get($edit.'?upload_error=too_large')->assertOk()
            ->assertSee('That upload was too large for the server (limit 260 MB in total), so nothing was saved.');
        $this->assertSame(0, $p->videos()->count());
    }

    public function test_php_ini_sizes_are_read_in_bytes(): void
    {
        $this->assertSame(2 * 1024 ** 2, UploadLimits::iniBytes('2M'));
        $this->assertSame(1024 ** 3, UploadLimits::iniBytes('1G'));
        $this->assertSame(512 * 1024, UploadLimits::iniBytes('512K'));
        $this->assertSame(512 * 1024, UploadLimits::iniBytes('512k'));
        $this->assertSame(1048576, UploadLimits::iniBytes('1048576'));
        $this->assertSame(0, UploadLimits::iniBytes(''));
        $this->assertSame(0, UploadLimits::iniBytes(false));
        $this->assertSame(0, UploadLimits::iniBytes('0'));
        $this->assertSame(0, UploadLimits::iniBytes('-1'));
        $this->assertSame(['100 MB', '1.5 MB', '512 KB'], [UploadLimits::mb(104857600), UploadLimits::mb(1572864), UploadLimits::mb(524288)]);
    }

    public function test_the_super_admin_sees_disk_usage(): void
    {
        Storage::disk('uploads')->put('properties/mgr-0009/a-1600.webp', str_repeat('x', 2048));
        Storage::disk('uploads')->put('properties/mgr-0009/videos/v.mp4', str_repeat('x', 4096));
        Storage::disk('uploads')->put('agents/applications/b-800.webp', str_repeat('x', 1024));
        $this->actingAs($this->user('super_admin'))->get('/admin')->assertOk()
            ->assertSee('Disk space used by uploads')->assertSee('7 KB')->assertSee('4 KB');
        $this->actingAs($this->user('admin'))->get('/admin')->assertOk()->assertDontSee('Disk space used by uploads');
    }

    public function test_agent_application_photos_are_resized_to_webp(): void
    {
        $this->post('/api/agent-applications', [
            'name' => 'Amina Juma', 'email' => 'amina@example.test', 'phone' => '+255 712 345 678', 'accept_terms' => '1',
            'photo' => UploadedFile::fake()->image('me.jpg', 1200, 1200),
        ])->assertCreated();
        $path = \App\Models\AgentApplication::sole()->photo_path;
        $this->assertMatchesRegularExpression('#^agents/applications/[a-z0-9]{20}-800\.webp$#', $path);
        $this->assertSame([800, 800], $this->dims($path));
        $this->assertSame([400, 400], $this->dims(str_replace('-800', '-400', $path)));
    }

    public function test_the_real_listings_import_creates_the_8_published_company_listings_with_photos(): void
    {
        $this->artisan('listings:import-real', ['--export' => $dir = sys_get_temp_dir().'/mgr-export-'.uniqid()])->assertSuccessful();

        $this->assertSame(['MGR-0001', 'MGR-0002', 'MGR-0003', 'MGR-0004', 'MGR-0005', 'MGR-0006', 'MGR-0007', 'MGR-0008'], Property::orderBy('reference')->pluck('reference')->all());
        $this->assertSame(8, Property::public()->whereNull('agent_id')->count());
        $this->assertSame(61, PropertyImage::count());
        $this->assertSame(8, PropertyImage::where('is_cover', true)->count());
        $land = Property::where('reference', 'MGR-0005')->first();
        $this->assertSame('1030-m2-plot-at-mbezi-beach-africana-mgr-0005', $land->slug);
        $this->assertNull($land->bedrooms);
        $this->assertSame('negotiable', Property::where('reference', 'MGR-0002')->first()->priceOption->code);
        $this->assertSame('on_request', Property::where('reference', 'MGR-0004')->first()->priceOption->code);
        $this->assertContains('Unit sizes: 41 – 169 m²', Property::where('reference', 'MGR-0003')->first()->text()->highlights);
        $this->assertSame(Amenity::whereIn('name', ['Parking', 'Garden', 'Title deed'])->count(), Property::where('reference', 'MGR-0002')->first()->amenities()->count());
        $this->assertSame('MGR-0009', Property::nextReference()); // new listings continue after the 8

        $sql = file_get_contents("{$dir}/real-listings.sql");
        $this->assertSame(8, substr_count($sql, 'INSERT INTO properties '));
        $this->assertSame(61, substr_count($sql, 'INSERT INTO property_images '));
        $this->assertFileExists("{$dir}/uploads/properties/mgr-0001/mgr-0001-1-1600.webp");
        $this->assertFileExists("{$dir}/uploads/properties/mgr-0001/mgr-0001-1-800.webp");

        $this->artisan('listings:import-real')->assertSuccessful(); // second run skips existing ones
        $this->assertSame(8, Property::count());
        \Illuminate\Support\Facades\File::deleteDirectory($dir);
    }
}
