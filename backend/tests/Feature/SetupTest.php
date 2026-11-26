<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/** B1 project setup checks (plan/docs/BACKEND_CHECKLIST.md §1). */
class SetupTest extends TestCase
{
    public function test_health_check_returns_ok(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_default_welcome_page_is_removed(): void
    {
        // Since F15 the home address serves the React site, never Laravel's welcome page
        $this->assertFileDoesNotExist(resource_path('views/welcome.blade.php'));
        $this->get('/')->assertDontSee('Laravel has an incredibly rich ecosystem');
    }

    public function test_errors_show_no_details_to_visitors_and_are_logged(): void
    {
        Exceptions::fake();
        config(['app.debug' => false]);
        Route::get('/_setup-test-error', fn () => throw new RuntimeException('secret-detail-xyz'));

        $this->get('/_setup-test-error')
            ->assertStatus(500)
            ->assertDontSee('secret-detail-xyz')
            ->assertDontSee('RuntimeException');

        Exceptions::assertReported(RuntimeException::class);
    }

    public function test_uploads_disk_defaults_to_the_public_uploads_folder(): void
    {
        $this->assertSame(public_path('uploads'), config('filesystems.disks.uploads.root'));
    }

    public function test_uploads_disk_writes_into_the_configured_folder(): void
    {
        $dir = sys_get_temp_dir().'/mgr-uploads-'.uniqid();
        config(['filesystems.disks.uploads.root' => $dir, 'filesystems.disks.uploads.url' => 'https://example.test/uploads']);
        Storage::forgetDisk('uploads');

        Storage::disk('uploads')->put('photos/test.txt', 'ok');

        $this->assertFileExists($dir.'/photos/test.txt');
        $this->assertSame('https://example.test/uploads/photos/test.txt', Storage::disk('uploads')->url('photos/test.txt'));
        File::deleteDirectory($dir);
    }
}
