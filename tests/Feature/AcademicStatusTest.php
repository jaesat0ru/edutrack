<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\AcademicRiskService;
use App\Services\GroupMonitoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicStatusTest extends TestCase
{
    use RefreshDatabase;

    private function overdueTasks(int $count): \Illuminate\Support\Collection
    {
        return collect(range(1, $count))->map(fn () => new Task(['status' => 'in_progress', 'due_date' => now()->subDay()]));
    }

    public function test_three_levels_with_reasons(): void
    {
        $risk = app(AcademicRiskService::class);

        $this->assertSame('on_track', $risk->assess(collect([new Task(['status' => 'pending'])]), collect())['level']);

        $one = $risk->assess($this->overdueTasks(1), collect());
        $this->assertSame('needs_attention', $one['level']);
        $this->assertSame('Needs Attention', $one['status']);
        $this->assertSame(['1 overdue task'], $one['warnings']);
        $this->assertFalse($one['at_risk']);

        $two = $risk->assess($this->overdueTasks(2), collect());
        $this->assertSame('at_risk', $two['level']);
        $this->assertTrue($two['at_risk']);

        $smallDrop = $risk->assess(collect(), collect([
            new AcademicRecord(['cgpa' => 3.30, 'recorded_at' => '2026-03-01']),
            new AcademicRecord(['cgpa' => 3.15, 'recorded_at' => '2026-09-01']),
        ]));
        $this->assertSame('needs_attention', $smallDrop['level']);
        $this->assertSame(['CGPA dropped by 0.15 points'], $smallDrop['warnings']);
    }

    public function test_contribution_is_compared_with_a_fair_share_of_the_group(): void
    {
        $risk = app(AcademicRiskService::class);
        $tasks = collect([new Task(['status' => 'pending'])]);

        // Group of 5: a fair share is 20%.
        $this->assertSame('on_track', $risk->assess($tasks, collect(), 18, 5)['level']);
        $this->assertSame('needs_attention', $risk->assess($tasks, collect(), 15, 5)['level']);
        $this->assertSame('at_risk', $risk->assess($tasks, collect(), 8, 5)['level']);
        $this->assertSame(['contribution is only 8% (fair share is 20%)'], $risk->assess($tasks, collect(), 8, 5)['reasons']);
        $this->assertSame(['contribution is only 15% (fair share is 20%)'], $risk->assess($tasks, collect(), 15, 5)['warnings']);

        // Not judged when no contribution is given (no approved work in the group yet).
        $this->assertSame('on_track', $risk->assess($tasks, collect(), null, 5)['level']);
    }

    private function group(): array
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $leader = User::factory()->create(['role' => 'team_member', 'name' => 'Leader']);
        $member = User::factory()->create(['role' => 'team_member', 'name' => 'Member']);
        $workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'WAD201', 'name' => 'Web Apps'])->id,
            'lecturer_id' => $lecturer->id,
            'team_leader_id' => $leader->id,
            'name' => 'Alpha Team',
        ]);
        $workgroup->members()->sync([$leader->id, $member->id]);

        return [$lecturer, $leader, $member, $workgroup];
    }

    public function test_nobody_is_flagged_for_contribution_before_any_work_is_approved(): void
    {
        [, $leader, $member, $workgroup] = $this->group();
        foreach ([$leader, $member] as $person) {
            Task::create(['workgroup_id' => $workgroup->id, 'assigned_to' => $person->id, 'title' => 'Part', 'status' => 'in_progress', 'requires_proof' => true]);
        }

        $rows = app(GroupMonitoringService::class)->statsFor($workgroup)['members'];

        $this->assertTrue($rows->every(fn (array $row): bool => $row['academic_risk']['level'] === 'on_track'));
    }

    public function test_overall_group_progress_counts_only_approved_work(): void
    {
        [, $leader, $member, $workgroup] = $this->group();
        $approved = Task::create(['workgroup_id' => $workgroup->id, 'assigned_to' => $leader->id, 'title' => 'Done part', 'status' => 'completed', 'completion_percentage' => 100, 'requires_proof' => true]);
        TaskSubmission::create(['task_id' => $approved->id, 'user_id' => $leader->id, 'link' => 'https://example.test', 'status' => 'approved']);
        Task::create(['workgroup_id' => $workgroup->id, 'assigned_to' => $member->id, 'title' => 'Working part', 'status' => 'in_progress', 'completion_percentage' => 50, 'requires_proof' => true]);

        $this->assertSame(50, app(GroupMonitoringService::class)->statsFor($workgroup)['overall_progress']);
    }

    public function test_lecturer_sees_each_members_academic_status_and_reason(): void
    {
        [$lecturer, , $member, $workgroup] = $this->group();
        Task::create(['workgroup_id' => $workgroup->id, 'assigned_to' => $member->id, 'title' => 'Late part', 'status' => 'in_progress', 'due_date' => now()->subDay(), 'requires_proof' => true]);

        $this->actingAs($lecturer)
            ->get(route('lecturer.workgroups.monitor', $workgroup))
            ->assertOk()
            ->assertSee('Academic Status')
            ->assertSee('la-pill--needs_attention', false)
            ->assertSee('1 overdue task');
    }

    public function test_student_sees_their_own_status_on_the_dashboard(): void
    {
        [, , $member, $workgroup] = $this->group();

        $this->actingAs($member)
            ->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('My Status')
            ->assertSee('eu-status__pill--on_track', false)
            ->assertSee("You're on track.", false);

        Task::create(['workgroup_id' => $workgroup->id, 'assigned_to' => $member->id, 'title' => 'Late part', 'status' => 'in_progress', 'due_date' => now()->subDay(), 'requires_proof' => true]);

        $this->actingAs($member->fresh())
            ->get(route('student-dashboard'))
            ->assertSee('Needs Attention')
            ->assertSee('WAD201: 1 overdue task')
            ->assertSee(route('tasks.index'), false);
    }
}
