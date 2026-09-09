<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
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

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Updated task',
            'status' => 'completed',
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

    public function test_user_can_view_contribution_data_for_assigned_tasks(): void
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
            ->assertSee('Tracked task')
            ->assertSee('25%')
            ->assertSee('100%');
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

        $this->assertDatabaseHas('tasks', [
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

        $this->assertDatabaseHas('tasks', [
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