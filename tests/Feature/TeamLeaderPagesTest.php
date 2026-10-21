<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamLeaderPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $leader;

    private User $member;

    private Workgroup $alpha;

    protected function setUp(): void
    {
        parent::setUp();

        $this->leader = User::factory()->create(['role' => 'team_member', 'name' => 'Aina']);
        $this->member = User::factory()->create(['role' => 'team_member', 'name' => 'Bala']);
        $this->alpha = $this->group('WAD201', 'Alpha Team');
    }

    private function group(string $code, string $name): Workgroup
    {
        $group = Workgroup::create([
            'subject_id' => Subject::create(['code' => $code, 'name' => $code.' subject'])->id,
            'team_leader_id' => $this->leader->id,
            'name' => $name,
        ]);
        $group->members()->sync([$this->leader->id, $this->member->id]);

        return $group;
    }

    public function test_leader_sees_group_performance_and_their_own_work(): void
    {
        Task::create(['workgroup_id' => $this->alpha->id, 'assigned_to' => $this->leader->id, 'title' => 'Write the intro', 'status' => 'pending', 'requires_proof' => true]);

        $this->actingAs($this->leader)
            ->get(route('student-dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Group Performance', 'Alpha Team', 'My Own Work', 'My Status', 'Trends', 'Task &amp; Deadlines'], false)
            ->assertSee('Write the intro');
    }

    public function test_group_card_shows_a_progress_chart_and_contribution_as_a_percentage(): void
    {
        $this->actingAs($this->leader)->get(route('student-dashboard'))
            ->assertSee('No progress recorded yet.');

        $this->alpha->progressTrends()->create(['recorded_at' => today()->subDay(), 'completion_percentage' => 20]);
        $this->alpha->progressTrends()->create(['recorded_at' => today(), 'completion_percentage' => 60]);

        $this->actingAs($this->leader)->get(route('student-dashboard'))
            ->assertSee('aria-label="Approved progress of Alpha Team over time"', false)
            ->assertSee('<span>0%</span>', false);
    }

    public function test_sidebar_has_a_manage_link_for_every_group_led(): void
    {
        $this->actingAs($this->leader)->get(route('student-dashboard'))
            ->assertSee('Manage Group');

        $beta = $this->group('DBS202', 'Beta Team');

        $this->actingAs($this->leader)->get(route('student-dashboard'))
            ->assertSee('Manage WAD201')
            ->assertSee('Manage DBS202')
            ->assertSee(route('workgroups.tasks.index', $beta), false);
    }

    public function test_leader_sees_proof_waiting_for_review_and_members_do_not(): void
    {
        $this->actingAs($this->leader)->get(route('workgroups.tasks.index', $this->alpha))
            ->assertSee('Waiting for your review')
            ->assertSee("Nothing waiting. You're all caught up.", false);

        $task = Task::create(['workgroup_id' => $this->alpha->id, 'assigned_to' => $this->member->id, 'title' => 'Database design', 'status' => 'in_progress', 'requires_proof' => true]);
        TaskSubmission::create(['task_id' => $task->id, 'user_id' => $this->member->id, 'link' => 'https://example.test/work', 'status' => 'submitted']);

        $this->actingAs($this->leader)->get(route('workgroups.tasks.index', $this->alpha))
            ->assertSee('Database design')
            ->assertSee('Bala')
            ->assertSee(route('tasks.show', $task), false)
            ->assertDontSee("Nothing waiting. You're all caught up.", false);

        $this->actingAs($this->member)->get(route('workgroups.tasks.index', $this->alpha))
            ->assertOk()
            ->assertDontSee('Waiting for your review');
    }
}
