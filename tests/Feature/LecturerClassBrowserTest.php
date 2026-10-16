<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\FirestoreWorkgroupCatalog;
use App\Services\FirestoreWorkgroupStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lecturer flow: Subjects and Classes -> class tiles -> groups -> monitoring.
 */
class LecturerClassBrowserTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;

    private User $otherLecturer;

    private User $student;

    private Subject $subject;

    private Subject $otherSubject;

    private Workgroup $alpha;

    private Workgroup $gamma;

    private Workgroup $noClass;

    private Workgroup $otherLecturersGroup;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mock(FirestoreWorkgroupCatalog::class, function ($mock): void {
            $mock->shouldReceive('existingInFirestore')->andReturnUsing(fn ($workgroups) => $workgroups);
        });

        $this->lecturer = User::factory()->create(['role' => 'lecturer', 'name' => 'Sir Firdaus']);
        $this->otherLecturer = User::factory()->create(['role' => 'lecturer', 'name' => 'Madam Other']);
        $this->student = User::factory()->create(['role' => 'team_member', 'name' => 'Aina Student']);

        $this->subject = Subject::create(['code' => 'CBS2332', 'name' => 'Cloud Basics']);
        $this->otherSubject = Subject::create(['code' => 'DBS202', 'name' => 'Database Systems']);

        $this->alpha = $this->group('Alpha Team', 'SWE 5', $this->lecturer, $this->subject);
        $this->group('Beta Team', 'SWE 5', $this->lecturer, $this->subject);
        $this->gamma = $this->group('Gamma Team', 'SWE 7', $this->lecturer, $this->subject);
        $this->noClass = $this->group('Delta Team', null, $this->lecturer, $this->subject);
        $this->otherLecturersGroup = $this->group('Omega Team', 'SWE 5', $this->otherLecturer, $this->subject);
        $this->group('Hidden Team', 'SWE 1', $this->otherLecturer, $this->otherSubject);

        $this->alpha->update(['team_leader_id' => $this->student->id]);
        $this->alpha->members()->sync([$this->student->id]);
    }

    private function group(string $name, ?string $class, User $lecturer, Subject $subject): Workgroup
    {
        return Workgroup::create([
            'name' => $name,
            'class_name' => $class,
            'subject_id' => $subject->id,
            'lecturer_id' => $lecturer->id,
        ]);
    }

    public function test_dashboard_shows_subjects_with_their_classes(): void
    {
        $this->actingAs($this->lecturer)->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('Subjects and Classes')
            ->assertSee('CBS2332')
            ->assertSeeInOrder(['SWE 5', 'SWE 7'])
            ->assertSee(Workgroup::NO_CLASS)
            ->assertSee(route('lecturer.classes.show', [$this->subject, 'SWE 5']), false)
            // Groups in the sidebar open the monitoring page.
            ->assertSee(route('lecturer.workgroups.monitor', $this->alpha), false)
            // Another lecturer's subject and groups are not shown as cards.
            ->assertDontSee(route('lecturer.subjects.show', $this->otherSubject), false)
            ->assertDontSee('Omega Team')
            ->assertDontSee('Choose subject!');
    }

    public function test_dashboard_has_an_empty_state_for_a_new_lecturer(): void
    {
        $newLecturer = User::factory()->create(['role' => 'lecturer']);

        $this->actingAs($newLecturer)->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('No subjects yet. Create a workgroup, or ask the admin to assign workgroups to you.');
    }

    public function test_subject_page_shows_class_tiles_only_to_its_lecturer(): void
    {
        $this->actingAs($this->lecturer)->get(route('lecturer.subjects.show', $this->subject))
            ->assertOk()
            ->assertSeeInOrder(['SWE 5', 'SWE 7', Workgroup::NO_CLASS]);

        // Nobody can open a subject they do not teach.
        $this->actingAs($this->lecturer)->get(route('lecturer.subjects.show', $this->otherSubject))->assertForbidden();
        $this->actingAs($this->student)->get(route('lecturer.subjects.show', $this->subject))->assertForbidden();
    }

    public function test_class_page_lists_only_this_lecturers_groups_in_that_class(): void
    {
        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 5']))
            ->assertOk()
            ->assertSee('CBS2332 - SWE 5')
            ->assertSee('Alpha Team')
            ->assertSee('Beta Team')
            ->assertSee('Leader: Aina Student')
            ->assertDontSee('Gamma Team')
            ->assertDontSee('Omega Team');

        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, Workgroup::NO_CLASS]))
            ->assertOk()
            ->assertSee('Delta Team');

        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 99']))
            ->assertOk()
            ->assertSee('No groups in this class yet.');

        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->otherSubject, 'SWE 1']))->assertForbidden();
    }

    public function test_monitoring_page_shows_group_stats_to_the_owning_lecturer_only(): void
    {
        $this->actingAs($this->lecturer)->get(route('lecturer.workgroups.monitor', $this->alpha))
            ->assertOk()
            ->assertSee('CBS2332 - SWE 5: Alpha Team')
            ->assertSee('Group Monitoring')
            ->assertSee('Overall Progress')
            ->assertSee('Plagiarism Risk')
            ->assertSee('Member Contribution')
            ->assertSee('Aina Student');

        // A group with no members shows an empty message instead of a blank table.
        $this->actingAs($this->lecturer)->get(route('lecturer.workgroups.monitor', $this->gamma))
            ->assertOk()
            ->assertSee('This group has no members yet.');

        $this->actingAs($this->otherLecturer)->get(route('lecturer.workgroups.monitor', $this->alpha))->assertForbidden();
        $this->actingAs($this->lecturer)->get(route('lecturer.workgroups.monitor', $this->otherLecturersGroup))->assertForbidden();
        $this->actingAs($this->student)->get(route('lecturer.workgroups.monitor', $this->alpha))->assertForbidden();
    }

    public function test_lecturer_opens_group_tasks_in_the_lecturer_layout_with_a_back_button(): void
    {
        \App\Models\Task::create([
            'workgroup_id' => $this->alpha->id,
            'assigned_to' => $this->student->id,
            'title' => 'Write the testing chapter',
            'status' => 'in_progress',
        ]);

        $this->actingAs($this->lecturer)->get(route('workgroups.tasks.index', $this->alpha))
            ->assertOk()
            ->assertSee('Write the testing chapter')
            ->assertSee('Plagiarism Check')
            ->assertSee(route('lecturer.workgroups.monitor', $this->alpha), false)
            ->assertSee('Back to monitoring')
            // No student-only links that would give the lecturer "Access denied".
            ->assertDontSee('CGPA Planner')
            ->assertDontSee('My Tasks')
            // The lecturer can look at the board but not drag cards.
            ->assertSee('draggable="false"', false)
            ->assertDontSee('draggable="true"', false);

        // Students still get the student layout.
        $this->actingAs($this->student)->get(route('workgroups.tasks.index', $this->alpha))
            ->assertOk()
            ->assertSee('My Tasks')
            ->assertDontSee('Back to monitoring');
    }

    public function test_lecturer_can_set_the_class_when_creating_a_workgroup(): void
    {
        $this->mock(FirestoreWorkgroupStore::class, fn ($mock) => $mock->shouldReceive('create'));

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.workgroups.store'), [
                'name' => 'Epsilon Team',
                'subject_id' => $this->subject->id,
                'subject_name' => 'Cloud Basics',
                'class_name' => ' SWE 9 ',
                'workgroup_member_ids' => [$this->student->id],
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHas('status', 'Workgroup created successfully.');

        $this->assertDatabaseHas('workgroups', ['name' => 'Epsilon Team', 'class_name' => 'SWE 9']);

        $this->actingAs($this->lecturer)->get(route('lecturer.subjects.show', $this->subject))->assertSee('SWE 9');
    }

    public function test_admin_sets_the_class_and_the_lecturer_pages_tally(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Any student account can be chosen as leader (the leader is per workgroup).
        $this->actingAs($admin)->get(route('admin.workgroups'))
            ->assertOk()
            ->assertSee('Aina Student')
            ->assertSee('<th>Class</th>', false);

        $this->actingAs($admin)
            ->put(route('admin.workgroups.update', $this->gamma), [
                'subject_id' => $this->subject->id,
                'class_name' => 'SWE 5',
                'name' => 'Gamma Team',
                'lecturer_id' => $this->lecturer->id,
                'team_leader_id' => $this->student->id,
                'member_names' => '',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Workgroup updated.');

        $this->assertSame('SWE 5', $this->gamma->fresh()->class_name);

        // Gamma moved from SWE 7 to SWE 5, so the lecturer sees it there and SWE 7 is gone.
        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 5']))->assertSee('Gamma Team');
        $this->actingAs($this->lecturer)->get(route('lecturer.subjects.show', $this->subject))->assertDontSee('SWE 7');
    }
}
