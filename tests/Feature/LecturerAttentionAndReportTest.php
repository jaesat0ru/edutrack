<?php

namespace Tests\Feature;

use App\Models\CourseClass;
use App\Models\Report;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\ContributionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LecturerAttentionAndReportTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;

    private Workgroup $workgroup;

    /** @var array<string, User> */
    private array $people = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->lecturer = User::factory()->create(['role' => 'lecturer', 'name' => 'Sir Firdaus']);
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Apps']);
        $class = CourseClass::create(['subject_id' => $subject->id, 'name' => 'SWE 5', 'lecturer_id' => $this->lecturer->id]);

        foreach (['Aina', 'Bala', 'Chen', 'Danish'] as $name) {
            $this->people[$name] = User::factory()->create(['role' => 'team_member', 'name' => $name]);
        }

        $this->workgroup = Workgroup::create([
            'subject_id' => $subject->id,
            'course_class_id' => $class->id,
            'lecturer_id' => $this->lecturer->id,
            'team_leader_id' => $this->people['Aina']->id,
            'name' => 'Alpha Team',
        ]);
        $this->workgroup->members()->attach(collect($this->people)->pluck('id'));
    }

    private function approvedTaskFor(User $person): void
    {
        $task = Task::create(['workgroup_id' => $this->workgroup->id, 'assigned_to' => $person->id, 'title' => 'Part for '.$person->name, 'status' => 'completed', 'completion_percentage' => 100, 'requires_proof' => true]);
        TaskSubmission::create(['task_id' => $task->id, 'user_id' => $person->id, 'link' => 'https://example.test', 'status' => 'approved']);
    }

    private function overdueTaskFor(User $person, string $title): void
    {
        Task::create(['workgroup_id' => $this->workgroup->id, 'assigned_to' => $person->id, 'title' => $title, 'status' => 'in_progress', 'due_date' => now()->subDays(2), 'requires_proof' => true]);
    }

    public function test_sidebar_dot_is_green_when_the_group_is_on_track(): void
    {
        $this->actingAs($this->lecturer)
            ->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertDontSee('Needs your attention')
            ->assertSee('group-item__dot lat-dot--on_track', false)
            ->assertSee('SWE 5 · <span class="lat-text--on_track">On Track</span>', false);
    }

    public function test_sidebar_dot_shows_the_most_serious_status_and_who_caused_it(): void
    {
        $this->overdueTaskFor($this->people['Danish'], 'Late one');
        $this->overdueTaskFor($this->people['Danish'], 'Late two');
        $this->overdueTaskFor($this->people['Bala'], 'Late three');

        $this->actingAs($this->lecturer)
            ->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('group-item__dot lat-dot--at_risk', false)
            ->assertSee('<span class="lat-text--at_risk">At Risk</span>', false)
            // Hovering the group says who and why.
            ->assertSee('Danish (At Risk): 2 overdue tasks', false)
            ->assertSee('Bala (Needs Attention): 1 overdue task', false)
            ->assertSee(route('lecturer.workgroups.monitor', $this->workgroup), false);
    }

    public function test_one_overdue_task_makes_the_dot_orange(): void
    {
        $this->overdueTaskFor($this->people['Bala'], 'Late one');

        $this->actingAs($this->lecturer)
            ->get(route('lecturer.dashboard'))
            ->assertSee('group-item__dot lat-dot--needs_attention', false)
            ->assertSee('<span class="lat-text--needs_attention">Needs Attention</span>', false);
    }

    public function test_report_shows_academic_status_explains_the_numbers_and_adds_up_to_100(): void
    {
        foreach (['Aina', 'Bala', 'Chen'] as $name) {
            $this->approvedTaskFor($this->people[$name]);
        }
        $this->overdueTaskFor($this->people['Danish'], 'Late one');

        $this->actingAs($this->lecturer)->post(route('reports.store'), ['workgroup_id' => $this->workgroup->id]);
        $report = Report::query()->where('workgroup_id', $this->workgroup->id)->latest('id')->firstOrFail();

        $this->actingAs($this->lecturer)
            ->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('<th>Academic status</th>', false)
            ->assertDontSee('<th>Status</th>', false)
            ->assertSee('la-pill--at_risk', false)
            ->assertSee('is how much of the group\'s work the team leader has approved', false)
            ->assertSee('Participation')
            ->assertSeeInOrder(['Aina', '34%', 'Bala', '33%', 'Chen', '33%', 'Danish', '0%']);

        $this->actingAs($this->lecturer)
            ->get(route('lecturer.workgroups.monitor', $this->workgroup))
            ->assertSeeInOrder(['Aina', '34%', 'Bala', '33%', 'Chen', '33%', 'Danish', '0%']);
    }

    public function test_monitor_heading_keeps_the_leader_line_under_the_title_and_colours_by_meaning(): void
    {
        $this->actingAs($this->lecturer)
            ->get(route('lecturer.workgroups.monitor', $this->workgroup))
            ->assertOk()
            // Inside the title block, before the buttons, so wrapped buttons cannot cover it.
            ->assertSeeInOrder(['<h1>WAD201 - SWE 5: Alpha Team</h1>', 'la-monitor-head__sub', 'Leader: Aina', 'Participation:', 'Generate progress report'], false)
            ->assertDontSee('lc-subtitle', false)
            // Nobody has approved work yet: contribution is "Balanced" (green), plagiarism not checked (grey).
            ->assertSee('la-tone--good">Balanced', false)
            ->assertSee('la-tone--none">Not checked', false);
    }

    public function test_whole_percentages_add_up_to_100_and_leave_other_totals_alone(): void
    {
        $this->assertSame([34, 33, 33, 0], ContributionService::wholePercentages([33.33, 33.33, 33.33, 0]));
        $this->assertSame([17, 17, 17, 17, 16, 16], ContributionService::wholePercentages(array_fill(0, 6, 100 / 6)));
        $this->assertSame(100, array_sum(ContributionService::wholePercentages([12.5, 37.5, 25.4, 24.6])));
        $this->assertSame([0, 0, 0], ContributionService::wholePercentages([0, 0, 0]));
    }
}
