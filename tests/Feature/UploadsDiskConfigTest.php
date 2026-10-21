<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UploadsDiskConfigTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploads_default_to_the_local_and_public_disks(): void
    {
        $this->assertSame('local', config('filesystems.uploads'));
        $this->assertSame('public', config('filesystems.uploads_public'));
    }

    public function test_profile_photo_goes_to_the_configured_public_disk(): void
    {
        config(['filesystems.uploads_public' => 'photos']);
        config(['filesystems.disks.photos' => ['driver' => 'local', 'root' => storage_path('framework/testing/photos')]]);
        Storage::fake('photos');
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'lecturer']);

        $this->actingAs($user)
            ->post(route('settings.profile-photo.update'), [
                'profile_photo' => UploadedFile::fake()->image('profile.png'),
            ])
            ->assertRedirect();

        Storage::disk('photos')->assertExists($user->fresh()->profile_photo_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_report_archive_reads_from_the_configured_uploads_disk(): void
    {
        config(['filesystems.uploads' => 'bucket']);
        config(['filesystems.disks.bucket' => ['driver' => 'local', 'root' => storage_path('framework/testing/bucket')]]);
        Storage::fake('bucket');
        Storage::fake('local');
        Storage::disk('bucket')->put('reports/final.pdf', 'pdf-bytes');
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('admin.system-data.archive'))->assertOk();

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()));
        $this->assertSame('pdf-bytes', $zip->getFromName('reports/final.pdf'));
        $zip->close();
    }

    public function test_report_archive_reports_nothing_to_archive_when_the_disk_is_empty(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.system-data.archive'))->assertNotFound();
    }
}
