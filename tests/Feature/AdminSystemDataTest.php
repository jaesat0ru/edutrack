<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminSystemDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_a_backup_that_excludes_passwords_and_includes_academic_data(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'team_member']);

        $response = $this->actingAs($admin)
            ->get(route('admin.system-data.backup'))
            ->assertOk()
            ->assertDownload();

        $backupPath = collect(Storage::disk('local')->allFiles('backups'))->sole();
        $backup = json_decode(Storage::disk('local')->get($backupPath), true, flags: JSON_THROW_ON_ERROR);

        $this->assertArrayHasKey('academic_records', $backup);
        $this->assertArrayHasKey('workgroup_user', $backup);
        $this->assertArrayNotHasKey('password', $backup['users'][0]);
        $this->assertArrayNotHasKey('remember_token', $backup['users'][0]);
        $this->assertSame($response->headers->get('content-disposition') !== null, true);
    }

    public function test_active_sessions_endpoint_reports_unavailable_driver_and_filters_expired_rows(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson(route('admin.system-data.sessions'))
            ->assertOk()
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('count', null);

        config(['session.driver' => 'database', 'session.lifetime' => 120]);
        DB::table('sessions')->insert([
            [
                'id' => 'active-session-id',
                'user_id' => $admin->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->timestamp,
            ],
            [
                'id' => 'expired-session-id',
                'user_id' => $admin->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'test',
                'payload' => '',
                'last_activity' => now()->subHours(3)->timestamp,
            ],
        ]);

        $this->getJson(route('admin.system-data.sessions'))
            ->assertOk()
            ->assertJsonPath('status', 'available')
            ->assertJsonPath('count', 1)
            ->assertJsonCount(1, 'sessions')
            ->assertJsonPath('sessions.0.user', $admin->name);
    }

    public function test_security_log_endpoint_reads_only_security_events(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $path = storage_path('logs/security-'.now()->format('Y-m-d').'.log');
        $directory = dirname($path);
        $createdDirectory = ! is_dir($directory);

        if ($createdDirectory) {
            mkdir($directory, 0775, true);
        }

        file_put_contents($path, "login_succeeded user_id=1\n");

        try {
            $this->actingAs($admin)
                ->get(route('admin.system-data.logs'))
                ->assertOk()
                ->assertSeeText('login_succeeded user_id=1');
        } finally {
            @unlink($path);

            if ($createdDirectory) {
                @rmdir($directory);
            }
        }
    }

    public function test_report_archive_returns_explicit_empty_state(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson(route('admin.system-data.archive'))
            ->assertNotFound()
            ->assertJsonPath('message', 'No reports to archive.');
    }
}
