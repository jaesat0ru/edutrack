<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\ContributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Contribution and progress must come from work the team leader approved,
 * not from numbers a student types in or from saving many times.
 */
class TaskFairnessTest extends TestCase
{
    use RefreshDatabase;

    private User $leader;

    private User $member;

    private User $other;

    private Workgroup $workgroup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->leader = User::factory()->create(['role' => 'team_member', 'name' => 'Leader']);
        $this->member = User::factory()->create(['role' => 'team_member', 'name' => 'Member']);
        $this->other = User::factory()->create(['role' => 'team_member', 'name' => 'Other']);
        $this->workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'FAIR1', 'name' => 'Fairness'])->id,
            'team_leader_id' => $this->leader->id,
            'name' => 'Fair Team',
        ]);
        $this->workgroup->members()->sync([$this->leader->id, $this->member->id, $this->other->id]);
    }

    private function task(User $assignee, array $attributes = []): Task
    {
        return Task::create($attributes + [
            'workgroup_id' => $this->workgroup->id,
            'assigned_to' => $assignee->id,
            'title' => 'Part for '.$assignee->name,
            'description' => 'Leader instructions',
            'status' => 'pending',
            'requires_proof' => true,
        ]);
    }

    private function approve(Task $task): void
    {
        TaskSubmission::create([
            'task_id' => $task->id,
            'user_id' => $task->assigned_to,
            'link' => 'https://example.test/work',
            'status' => TaskSubmission::STATUS_APPROVED,
        ]);
        $task->update(['status' => 'completed', 'completion_percentage' => 100]);
    }

    public function test_member_cannot_mark_a_task_done_through_the_form_without_approval(): void
    {
        $task = $this->task($this->member, ['status' => 'in_progress']);

        $this->actingAs($this->member)
            ->from(route('tasks.show', $task))
            ->put(route('tasks.update', $task), [
                'title' => $task->title,
                'status' => 'completed',
                'completion_percentage' => 100,
            ])
            ->assertRedirect(route('tasks.show', $task))
            ->assertSessionHasErrors('status');

        $this->assertSame('in_progress', $task->fresh()->status);
    }

    public function test_member_cannot_change_the_leaders_text_or_type_their_own_percentage(): void
    {
        $task = $this->task($this->member);

        $this->actingAs($this->member)
            ->put(route('tasks.update', $task), [
                'title' => 'My new title',
                'description' => 'I rewrote the instructions',
                'due_date' => '2030-01-01 10:00',
                'status' => 'in_progress',
                'actual_hours' => 3,
                'completion_percentage' => 100,
            ])
            ->assertRedirect(route('tasks.show', $task));

        $task->refresh();
        $this->assertSame('Part for Member', $task->title);
        $this->assertSame('Leader instructions', $task->description);
        $this->assertNull($task->due_date);
        $this->assertSame('in_progress', $task->status);
        $this->assertSame(50, (int) $task->completion_percentage);
        $this->assertEquals(3, $task->actual_hours);
    }

    public function test_approved_work_cannot_be_dragged_back_out_of_done(): void
    {
        $task = $this->task($this->member);
        $this->approve($task);

        $this->actingAs($this->member)
            ->patchJson(route('tasks.status', $task), ['status' => 'in_progress'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This work was already approved, so the task stays Done.');

        $this->assertSame('completed', $task->fresh()->status);
    }

    public function test_saving_many_times_does_not_raise_contribution(): void
    {
        $memberTask = $this->task($this->member);
        $otherTask = $this->task($this->other);
        $this->approve($memberTask);
        $this->approve($otherTask);

        foreach (range(1, 10) as $ignored) {
            TaskActivityLog::create(['task_id' => $memberTask->id, 'user_id' => $this->member->id, 'action' => 'progress_updated']);
        }

        $rows = app(ContributionService::class)
            ->memberRowsFor($this->workgroup, $this->workgroup->members()->get())
            ->keyBy('id');

        $this->assertSame(50.0, $rows[$this->member->id]['contribution']);
        $this->assertSame(50.0, $rows[$this->other->id]['contribution']);
        $this->assertSame(0.0, (float) $rows[$this->leader->id]['contribution']);
    }

    public function test_typed_hours_do_not_change_any_score(): void
    {
        $memberTask = $this->task($this->member, ['actual_hours' => 99]);
        $otherTask = $this->task($this->other, ['actual_hours' => 1]);
        $this->approve($memberTask);
        $this->approve($otherTask);

        app(ContributionService::class)->recalculateForTask($memberTask);

        $this->assertEquals(50, $memberTask->fresh()->contribution_score);
        $this->assertEquals(50, $otherTask->fresh()->contribution_score);
    }

    public function test_group_progress_counts_only_approved_work(): void
    {
        $approved = $this->task($this->member);
        $this->approve($approved);
        // In progress but not approved: shows 50% on the card, counts 0% for the group.
        $working = $this->task($this->other, ['status' => 'in_progress', 'completion_percentage' => 50]);

        app(ContributionService::class)->recalculateForTask($working);

        $this->assertDatabaseHas('progress_trends', [
            'workgroup_id' => $this->workgroup->id,
            'completion_percentage' => 50,
        ]);
    }

    public function test_uploading_proof_and_a_redo_both_show_in_progress_as_fifty_percent(): void
    {
        $task = $this->task($this->member);

        $this->actingAs($this->member)
            ->post(route('submissions.store', $task), ['link' => 'https://example.test/my-work'])
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('in_progress', $task->status);
        $this->assertSame(50, (int) $task->completion_percentage);

        $submission = $task->submissions->sortByDesc('id')->firstOrFail();
        $this->actingAs($this->leader)
            ->post(route('submissions.review', $submission), ['decision' => 'reject', 'review_note' => 'Add more detail'])
            ->assertSessionHasNoErrors();

        $task->refresh();
        $this->assertSame('in_progress', $task->status);
        $this->assertSame(50, (int) $task->completion_percentage);
    }

    public function test_member_task_page_has_start_button_and_no_typed_progress_fields(): void
    {
        $task = $this->task($this->member);

        $this->actingAs($this->member)
            ->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Start working')
            ->assertSee('For your own record. Not used for scores.')
            ->assertDontSee('name="completion_percentage"', false)
            ->assertDontSee('name="description"', false)
            ->assertDontSee('<select id="status"', false);
    }

    public function test_leader_still_edits_the_task_instructions_and_deadline(): void
    {
        $task = $this->task($this->member);

        $this->actingAs($this->leader)
            ->get(route('tasks.show', $task))
            ->assertOk()
            ->assertSee('Instructions for the member')
            ->assertSee('name="due_date"', false);

        $this->actingAs($this->leader)
            ->put(route('tasks.update', $task), [
                'title' => 'Clearer title',
                'description' => 'Clearer instructions',
                'status' => 'pending',
            ])
            ->assertRedirect(route('tasks.show', $task));

        $this->assertSame('Clearer instructions', $task->fresh()->description);
    }
}
