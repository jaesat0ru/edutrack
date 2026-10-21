<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\ContributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_no_assigned_tasks_sees_empty_state(): void
    {
        $user = User::factory()->create(['role' => 'team_member']);

        $this->actingAs($user)
            ->get('/tasks')
            ->assertOk()
            ->assertSee('No tasks are currently assigned to you.');
    }

    public function test_user_can_view_and_update_an_assigned_task(): void
    {
        $user = User::factory()->create(['role' => 'team_member']);
        $workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'CS101', 'name' => 'Computer Science'])->id,
            'name' => 'Team Alpha',
        ]);
        $task = Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $user->id,
            'title' => 'Initial task',
            'description' => 'Initial description',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Initial task');

        $this->actingAs($user)
            ->put(route('tasks.update', $task), [
                'title' => 'Updated task',
                'description' => 'Updated description',
                'status' => 'completed',
                'due_date' => '2026-08-30 12:00',
                'completion_percentage' => 100,
            ])
            ->assertRedirect(route('tasks.show', $task));

        // A member moves the task, but the leader's title and instructions stay unchanged.
        $this->assertFirestoreHas('tasks', [
            'id' => $task->id,
            'title' => 'Initial task',
            'description' => 'Initial description',
            'status' => 'completed',
            'completion_percentage' => 100,
        ]);
        $this->assertFirestoreHas('task_activity_logs', [
            'task_id' => $task->id,
            'user_id' => $user->id,
            'action' => 'progress_updated',
        ]);
    }

    public function test_team_leader_can_manage_a_task_in_their_workgroup(): void
    {
        $teamLeader = User::factory()->create(['role' => 'team_leader']);
        $workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'CS103', 'name' => 'Databases'])->id,
            'team_leader_id' => $teamLeader->id,
            'name' => 'Team Gamma',
        ]);
        $task = Task::create([
            'workgroup_id' => $workgroup->id,
            'title' => 'Review schema',
            'status' => 'pending',
        ]);

        $this->actingAs($teamLeader)
            ->get(route('tasks.show', $task))
            ->assertOk();

        $this->actingAs($teamLeader)
            ->put(route('tasks.update', $task), [
                'title' => 'Review updated schema',
                'status' => 'in_progress',
                'completion_percentage' => 50,
            ])
            ->assertRedirect(route('tasks.show', $task));
    }

    public function test_contribution_page_does_not_list_tasks_from_the_add_task_modal(): void
    {
        $user = User::factory()->create(['role' => 'team_member']);
        $workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'CS106', 'name' => 'Project Tracking'])->id,
            'name' => 'Team Zeta',
        ]);
        Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $user->id,
            'title' => 'Tracked task',
            'status' => 'in_progress',
            'actual_hours' => 2,
            'completion_percentage' => 25,
            'contribution_score' => 100,
        ]);

        $this->actingAs($user)
            ->get(route('contribution.index'))
            ->assertOk()
            ->assertSee('Group Members Participation')
            ->assertDontSee('Tracked task');
    }

    public function test_contribution_heatmap_and_participation_use_approved_completion_not_update_count(): void
    {
        $leader = User::factory()->create(['role' => 'team_leader']);
        $firstMember = User::factory()->create(['role' => 'team_member', 'name' => 'First Member']);
        $secondMember = User::factory()->create(['role' => 'team_member', 'name' => 'Second Member']);
        $workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'CS107', 'name' => 'Contribution Analysis'])->id,
            'team_leader_id' => $leader->id,
            'name' => 'Contribution Group',
        ]);
        $workgroup->members()->sync([$firstMember->id, $secondMember->id]);
        $firstTask = Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $firstMember->id,
            'title' => 'First member task',
            'status' => 'completed',
            'completion_percentage' => 100,
        ]);
        $secondTask = Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $secondMember->id,
            'title' => 'Second member task',
            'status' => 'completed',
            'completion_percentage' => 100,
        ]);

        foreach (range(1, 3) as $index) {
            TaskActivityLog::create([
                'task_id' => $firstTask->id,
                'user_id' => $firstMember->id,
                'action' => 'progress_updated',
            ]);
        }
        TaskActivityLog::create([
            'task_id' => $secondTask->id,
            'user_id' => $secondMember->id,
            'action' => 'progress_updated',
        ]);

        $memberRows = app(ContributionService::class)
            ->memberRowsFor($workgroup, $workgroup->members()->orderBy('name')->get())
            ->keyBy('id');

        // Both finished the same amount of work. The first member saved more updates,
        // which keeps them Active but does not give them a bigger share.
        $this->assertSame(50.0, $memberRows[$firstMember->id]['contribution']);
        $this->assertSame(50.0, $memberRows[$secondMember->id]['contribution']);
        $this->assertSame(3, $memberRows[$firstMember->id]['activity_count']);

        $response = $this->actingAs($firstMember)
            ->get(route('contribution.index'))
            ->assertOk()
            ->assertSee('Task Completion Heatmap')
            ->assertSee('Group Members Participation');

        $response->assertViewHas('heatmap', fn ($heatmap): bool => $heatmap->first()['workgroup_id'] === $workgroup->id
            && $heatmap->first()['members'][0]['contribution'] === 50.0
            && $heatmap->first()['members'][1]['contribution'] === 50.0);
        $response->assertViewHas('participation', fn ($participation): bool => $participation[$firstMember->id] === 50.0
            && $participation[$secondMember->id] === 50.0);
    }

    public function test_invalid_task_update_is_rejected_without_changes(): void
    {
        $user = User::factory()->create(['role' => 'team_member']);
        $workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'CS104', 'name' => 'Testing'])->id,
            'name' => 'Team Delta',
        ]);
        $task = Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $user->id,
            'title' => 'Original task',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->from(route('tasks.show', $task))
            ->put(route('tasks.update', $task), [
                'title' => '',
                'status' => 'invalid',
                'completion_percentage' => 101,
            ])
            ->assertRedirect(route('tasks.show', $task))
            ->assertSessionHasErrors(['title', 'status', 'completion_percentage']);

        $this->assertFirestoreHas('tasks', [
            'id' => $task->id,
            'title' => 'Original task',
            'status' => 'pending',
        ]);
    }

    public function test_task_update_recalculates_contribution_and_progress_trend(): void
    {
        $user = User::factory()->create(['role' => 'team_member']);
        $workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'CS105', 'name' => 'Project Work'])->id,
            'name' => 'Team Epsilon',
        ]);
        $task = Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $user->id,
            'title' => 'Build heatmap',
            'status' => 'in_progress',
            'actual_hours' => 4,
            'completion_percentage' => 50,
        ]);

        $this->actingAs($user)
            ->put(route('tasks.update', $task), [
                'title' => 'Build heatmap',
                'status' => 'completed',
                'actual_hours' => 8,
                'completion_percentage' => 100,
            ])
            ->assertRedirect(route('tasks.show', $task));

        $this->assertFirestoreHas('tasks', [
            'id' => $task->id,
            'actual_hours' => 8,
            'completion_percentage' => 100,
            'contribution_score' => 100,
        ]);
        $this->assertDatabaseHas('progress_trends', [
            'workgroup_id' => $workgroup->id,
            'completion_percentage' => 100,
        ]);
    }

    public function test_user_cannot_view_or_update_another_users_task(): void
    {
        $user = User::factory()->create(['role' => 'team_member']);
        $otherUser = User::factory()->create(['role' => 'team_member']);
        $workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'CS102', 'name' => 'Software Engineering'])->id,
            'name' => 'Team Beta',
        ]);
        $task = Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $otherUser->id,
            'title' => 'Private task',
            'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('tasks.show', $task))->assertForbidden();
        $this->actingAs($user)->put(route('tasks.update', $task), [
            'title' => 'Changed task',
            'status' => 'completed',
        ])->assertForbidden();
    }
}