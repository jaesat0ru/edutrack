<?php

namespace Tests\Feature;

use App\Models\HistoryEvent;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertsTest extends TestCase
{
    use RefreshDatabase;

    private User $leader;

    private User $member;

    private Workgroup $workgroup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->leader = User::factory()->create(['role' => 'team_member', 'name' => 'Aina']);
        $this->member = User::factory()->create(['role' => 'team_member', 'name' => 'Bala']);
        $this->workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'WAD201', 'name' => 'Web Apps'])->id,
            'team_leader_id' => $this->leader->id,
            'name' => 'Alpha Team',
        ]);
        $this->workgroup->members()->sync([$this->leader->id, $this->member->id]);
    }

    private function task(User $assignee, array $attributes = []): Task
    {
        return Task::create($attributes + [
            'workgroup_id' => $this->workgroup->id,
            'assigned_to' => $assignee->id,
            'title' => 'Database design',
            'status' => 'in_progress',
            'requires_proof' => true,
        ]);
    }

    public function test_settings_switches_show_and_save_the_real_preferences(): void
    {
        $this->member->update(['notify_plagiarism' => false]);

        // Load from the database like a real request, so the column defaults are present.
        $this->actingAs($this->member->fresh())
            ->get(route('settings'))
            ->assertOk()
            ->assertSee('action="'.route('settings.alerts.update').'"', false)
            ->assertSee('name="notify_contribution" value="1" checked', false)
            ->assertDontSee('name="notify_plagiarism" value="1" checked', false)
            // Email notifications is a real switch now, off by default.
            ->assertDontSee('Coming soon')
            ->assertSee('name="email_alerts" value="1"', false)
            ->assertDontSee('name="email_alerts" value="1" checked', false);

        $this->actingAs($this->member)
            ->put(route('settings.alerts.update'), [
                'notify_deadlines' => '1',
                'notify_plagiarism' => '1',
                'notify_contribution' => '0',
                'notify_academic_risk' => '1',
            ])
            ->assertSessionHas('status', 'Notification preferences updated.');

        $this->member->refresh();
        $this->assertTrue($this->member->notify_plagiarism);
        $this->assertFalse($this->member->notify_contribution);
    }

    public function test_contribution_alerts_are_on_for_new_users(): void
    {
        $this->assertTrue(User::factory()->create()->fresh()->notify_contribution);
    }

    public function test_approve_and_submit_messages_are_contribution_alerts_that_follow_the_switch(): void
    {
        $task = $this->task($this->member);

        $this->actingAs($this->member)->post(route('submissions.store', $task), ['link' => 'https://example.test/work']);
        $this->assertDatabaseHas('history_events', ['user_id' => $this->leader->id, 'type' => 'contribution', 'title' => 'Bala submitted proof']);

        $submission = $task->submissions->sortByDesc('id')->firstOrFail();
        $this->actingAs($this->leader)->post(route('submissions.review', $submission), ['decision' => 'approve']);
        $this->assertDatabaseHas('history_events', ['user_id' => $this->member->id, 'type' => 'contribution', 'title' => 'Your work was approved']);

        // With the switch off, the next approval is not recorded.
        $this->member->update(['notify_contribution' => false]);
        $second = $this->task($this->member, ['title' => 'Report']);
        $proof = TaskSubmission::create(['task_id' => $second->id, 'user_id' => $this->member->id, 'link' => 'https://example.test/2', 'status' => 'submitted']);
        $this->actingAs($this->leader)->post(route('submissions.review', $proof), ['decision' => 'approve']);

        $this->assertSame(1, HistoryEvent::query()->where('user_id', $this->member->id)->where('title', 'Your work was approved')->count());
    }

    public function test_daily_risk_check_warns_once_and_respects_the_switch(): void
    {
        foreach ([1, 2] as $days) {
            $this->task($this->member, ['title' => "Late part {$days}", 'due_date' => now()->subDays($days + 1)]);
        }

        $this->artisan('history:risk-alerts')->assertSuccessful();
        $this->artisan('history:risk-alerts')->assertSuccessful();

        $alerts = HistoryEvent::query()->where('user_id', $this->member->id)->where('type', 'academic_risk')->get();
        $this->assertCount(1, $alerts);
        $this->assertSame('You are At Risk in WAD201', $alerts->first()->title);
        $this->assertSame('2 overdue tasks.', $alerts->first()->message);

        // The leader has nothing overdue, so no warning.
        $this->assertDatabaseMissing('history_events', ['user_id' => $this->leader->id, 'type' => 'academic_risk']);

        // Switched off: no new warning even after a week.
        HistoryEvent::query()->update(['created_at' => now()->subDays(8)]);
        $this->member->update(['notify_academic_risk' => false]);
        $this->artisan('history:risk-alerts')->assertSuccessful();
        $this->assertSame(1, HistoryEvent::query()->where('user_id', $this->member->id)->where('type', 'academic_risk')->count());
    }

    public function test_a_worse_level_is_sent_straight_away(): void
    {
        $this->task($this->member, ['title' => 'Late part', 'due_date' => now()->subDays(2)]);
        $this->artisan('history:risk-alerts');
        $this->assertDatabaseHas('history_events', ['user_id' => $this->member->id, 'title' => 'Your WAD201 work needs attention']);

        $this->task($this->member, ['title' => 'Another late part', 'due_date' => now()->subDays(3)]);
        $this->artisan('history:risk-alerts');
        $this->assertDatabaseHas('history_events', ['user_id' => $this->member->id, 'title' => 'You are At Risk in WAD201']);
    }

    public function test_an_unfinished_task_due_yesterday_gets_one_overdue_notice(): void
    {
        $this->task($this->member, ['title' => 'Testing chapter', 'due_date' => now()->subDay()->setTime(17, 0)]);
        $this->task($this->member, ['title' => 'Finished part', 'status' => 'completed', 'due_date' => now()->subDay()->setTime(17, 0)]);

        $this->artisan('history:deadline-reminders')->assertSuccessful();

        $this->assertDatabaseHas('history_events', [
            'user_id' => $this->member->id,
            'type' => 'deadline',
            'title' => 'Task overdue',
            'message' => 'WAD201: "Testing chapter" was due yesterday and is not finished yet.',
        ]);
        $this->assertSame(1, HistoryEvent::query()->where('title', 'Task overdue')->count());
    }
}
