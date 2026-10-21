<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Tests\TestCase;

class BackfillColleagueUpdateTest extends TestCase
{
    public function test_backfill_updates_alerts_and_task_completion_and_is_repeatable(): void
    {
        $user = User::factory()->create(['notify_contribution' => false]);
        $pending = Task::create(['workgroup_id' => 1, 'title' => 'A', 'status' => 'pending', 'completion_percentage' => 30]);
        $working = Task::create(['workgroup_id' => 1, 'title' => 'B', 'status' => 'in_progress', 'completion_percentage' => 0]);
        $done = Task::create(['workgroup_id' => 1, 'title' => 'C', 'status' => 'completed', 'completion_percentage' => 100]);

        $this->artisan('firestore:backfill-colleague-update', ['--dry-run' => true])
            ->expectsOutputToContain('Would update 1 user(s) and 2 task(s).')->assertSuccessful();
        $this->assertFalse(User::find($user->id)->notify_contribution);

        $this->artisan('firestore:backfill-colleague-update')
            ->expectsOutputToContain('Updated 1 user(s) and 2 task(s).')->assertSuccessful();

        $this->assertTrue(User::find($user->id)->notify_contribution);
        $this->assertSame(0, (int) Task::find($pending->id)->completion_percentage);
        $this->assertSame(50, (int) Task::find($working->id)->completion_percentage);
        $this->assertSame(100, (int) Task::find($done->id)->completion_percentage);

        $this->artisan('firestore:backfill-colleague-update')
            ->expectsOutputToContain('Updated 0 user(s) and 0 task(s).')->assertSuccessful();
    }
}
