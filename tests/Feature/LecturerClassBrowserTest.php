<?php

namespace Tests\Feature;

use App\Models\CourseClass;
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
        $this->group('Delta Team', null, $this->lecturer, $this->subject);
        $this->otherLecturersGroup = $this->group('Omega Team', 'SWE 5', $this->otherLecturer, $this->subject);
        $this->group('Hidden Team', 'SWE 1', $this->otherLecturer, $this->otherSubject);

        $this->alpha->update(['team_leader_id' => $this->student->id]);
        $this->alpha->members()->sync([$this->student->id]);
    }

    private function group(string $name, ?string $class, User $lecturer, Subject $subject): Workgroup
    {
        $courseClass = $class === null ? null : CourseClass::firstOrCreate(
            ['subject_id' => $subject->id, 'name' => $class],
            ['lecturer_id' => $lecturer->id],
        );

        return Workgroup::create([
            'name' => $name,
            'course_class_id' => $courseClass?->id,
            'subject_id' => $subject->id,
            'lecturer_id' => $lecturer->id,
        ]);
    }

    private function classId(string $name, ?Subject $subject = null): int
    {
        return CourseClass::query()->where('subject_id', ($subject ?? $this->subject)->id)->where('name', $name)->value('id');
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
            // The sidebar lists subjects (with class and group counts), not groups.
            ->assertSee(route('lecturer.subjects.show', $this->subject), false)
            ->assertSee('3 classes · 4 groups')
            ->assertDontSee('Alpha Team')
            ->assertDontSee(route('lecturer.workgroups.monitor', $this->alpha), false)
            // Creating groups and assigning tasks happen on the class and group pages.
            ->assertDontSee('Create Workgroup')
            ->assertDontSee('Add Task')
            // Another lecturer's subject and groups are not shown.
            ->assertDontSee(route('lecturer.subjects.show', $this->otherSubject), false)
            ->assertDontSee('Omega Team')
            ->assertDontSee('Choose subject!');
    }

    public function test_dashboard_has_an_empty_state_for_a_new_lecturer(): void
    {
        $newLecturer = User::factory()->create(['role' => 'lecturer']);

        $this->actingAs($newLecturer)->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('No subjects yet. Ask the admin to assign a class to you in Manage Classes.');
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

    public function test_lecturer_picks_a_class_when_creating_a_workgroup(): void
    {
        $this->mock(FirestoreWorkgroupStore::class, fn ($mock) => $mock->shouldReceive('create'));

        // Step 3: "+ Create Workgroup" lives on the class page, with subject and class filled in.
        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 5']))
            ->assertOk()
            ->assertSee('+ Create Workgroup')
            ->assertSee('id="create-workgroup-overlay"', false)
            ->assertSee('name="course_class_id" value="'.$this->classId('SWE 5').'"', false)
            ->assertSee('Aina Student')
            ->assertSee('already in Alpha Team');

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.workgroups.store'), [
                'name' => 'Epsilon Team',
                'subject_id' => $this->subject->id,
                'subject_name' => 'Cloud Basics',
                'course_class_id' => $this->classId('SWE 7'),
                'back_to_class' => 'SWE 7',
                'workgroup_member_ids' => [$this->student->id],
            ])
            ->assertRedirect(route('lecturer.classes.show', [$this->subject, 'SWE 7']))
            ->assertSessionHas('status', 'Workgroup created successfully.');

        $this->assertDatabaseHas('workgroups', ['name' => 'Epsilon Team', 'course_class_id' => $this->classId('SWE 7')]);
        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 7']))
            ->assertSee('Epsilon Team')
            ->assertSee('Workgroup created successfully.');

        // A class of another subject (or another lecturer's class) is refused.
        $this->actingAs($this->lecturer)
            ->from(route('lecturer.dashboard'))
            ->post(route('lecturer.workgroups.store'), [
                'name' => 'Wrong Team',
                'subject_id' => $this->subject->id,
                'subject_name' => 'Cloud Basics',
                'course_class_id' => $this->classId('SWE 1', $this->otherSubject),
                'workgroup_member_ids' => [$this->student->id],
            ])
            ->assertSessionHasErrors(['course_class_id' => 'Choose a class that belongs to the selected subject.']);

        $this->assertDatabaseMissing('workgroups', ['name' => 'Wrong Team']);
    }

    public function test_add_task_on_the_group_page_does_not_change_the_team_leader(): void
    {
        $this->mock(\App\Services\FirestoreTaskStore::class, fn ($mock) => $mock->shouldReceive('create'));
        $second = User::factory()->create(['role' => 'team_member', 'name' => 'Bala Student']);
        $this->alpha->members()->attach($second->id);

        $this->actingAs($this->lecturer)->get(route('lecturer.workgroups.monitor', $this->alpha))
            ->assertOk()
            ->assertSee('+ Add Task')
            ->assertSee('Assign a task')
            ->assertSee('Team leader: Aina Student')
            ->assertSee('Change team leader');

        // No leader is sent from the Add Task form, so Aina stays the leader.
        $this->actingAs($this->lecturer)
            ->post(route('lecturer.tasks.store'), [
                'workgroup_id' => $this->alpha->id,
                'back_to' => 'monitor',
                'task_name' => 'Write the testing chapter',
                'member_ids' => [$this->student->id, $second->id],
            ])
            ->assertRedirect(route('lecturer.workgroups.monitor', $this->alpha))
            ->assertSessionHas('status', 'Task assigned successfully.');

        $this->assertSame($this->student->id, (int) $this->alpha->fresh()->team_leader_id);
        $this->assertDatabaseCount('tasks', 2);

        // Another lecturer cannot add tasks to this group.
        $this->actingAs($this->otherLecturer)
            ->post(route('lecturer.tasks.store'), [
                'workgroup_id' => $this->alpha->id,
                'task_name' => 'Sneaky task',
                'member_ids' => [$this->student->id],
            ])
            ->assertSessionHasErrors('workgroup_id');
        $this->assertDatabaseMissing('tasks', ['title' => 'Sneaky task']);
    }

    public function test_lecturer_changes_the_team_leader_on_the_group_page(): void
    {
        $second = User::factory()->create(['role' => 'team_member', 'name' => 'Bala Student']);
        $this->alpha->members()->attach($second->id);

        $this->actingAs($this->lecturer)
            ->put(route('lecturer.workgroups.leader', $this->alpha), ['team_leader_id' => $second->id])
            ->assertRedirect(route('lecturer.workgroups.monitor', $this->alpha))
            ->assertSessionHas('status', 'Bala Student is now the team leader.');

        $this->assertSame($second->id, (int) $this->alpha->fresh()->team_leader_id);
        // The account role does not change; the leader is per group.
        $this->assertSame('team_member', $second->fresh()->role);

        // Someone outside the group cannot become leader.
        $outsider = User::factory()->create(['role' => 'team_member']);
        $this->actingAs($this->lecturer)
            ->from(route('lecturer.workgroups.monitor', $this->alpha))
            ->put(route('lecturer.workgroups.leader', $this->alpha), ['team_leader_id' => $outsider->id])
            ->assertSessionHasErrors(['team_leader_id' => 'The team leader must be a member of this group.']);

        // Only the group's own lecturer can change it.
        $this->actingAs($this->otherLecturer)
            ->put(route('lecturer.workgroups.leader', $this->alpha), ['team_leader_id' => $this->student->id])
            ->assertForbidden();
        $this->actingAs($this->student)
            ->put(route('lecturer.workgroups.leader', $this->alpha), ['team_leader_id' => $this->student->id])
            ->assertForbidden();
        $this->assertSame($second->id, (int) $this->alpha->fresh()->team_leader_id);
    }

    public function test_lecturer_chooses_the_team_leader_when_creating_a_workgroup(): void
    {
        $this->mock(FirestoreWorkgroupStore::class, fn ($mock) => $mock->shouldReceive('create'));
        $second = User::factory()->create(['role' => 'team_member', 'name' => 'Bala Student']);

        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 5']))
            ->assertSee('Students and team leader');

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.workgroups.store'), [
                'name' => 'Theta Team',
                'subject_id' => $this->subject->id,
                'subject_name' => 'Cloud Basics',
                'course_class_id' => $this->classId('SWE 5'),
                'back_to_class' => 'SWE 5',
                'workgroup_member_ids' => [$this->student->id, $second->id],
                'team_leader_id' => $second->id,
            ])
            ->assertRedirect(route('lecturer.classes.show', [$this->subject, 'SWE 5']));

        $this->assertDatabaseHas('workgroups', ['name' => 'Theta Team', 'team_leader_id' => $second->id]);

        // The leader must be one of the ticked students.
        $this->actingAs($this->lecturer)
            ->from(route('lecturer.classes.show', [$this->subject, 'SWE 5']))
            ->post(route('lecturer.workgroups.store'), [
                'name' => 'Iota Team',
                'subject_id' => $this->subject->id,
                'subject_name' => 'Cloud Basics',
                'course_class_id' => $this->classId('SWE 5'),
                'workgroup_member_ids' => [$this->student->id],
                'team_leader_id' => $second->id,
            ])
            ->assertSessionHasErrors(['team_leader_id' => 'The team leader must be one of the ticked students.']);
        $this->assertDatabaseMissing('workgroups', ['name' => 'Iota Team']);
    }

    public function test_adding_a_task_to_a_submitted_group_is_blocked(): void
    {
        $this->alpha->update(['finalized_at' => now()]);

        $this->actingAs($this->lecturer)->get(route('lecturer.workgroups.monitor', $this->alpha))
            ->assertOk()
            ->assertSee('new tasks are blocked')
            ->assertSee('reopen the group in the Plagiarism Checker')
            ->assertDontSee('data-open-modal="add-task-overlay"', false);

        $this->actingAs($this->lecturer)
            ->from(route('lecturer.workgroups.monitor', $this->alpha))
            ->post(route('lecturer.tasks.store'), [
                'workgroup_id' => $this->alpha->id,
                'back_to' => 'monitor',
                'task_name' => 'Late task',
                'member_ids' => [$this->student->id],
            ])
            ->assertSessionHasErrors(['workgroup_id' => 'This group already submitted its final file. Reopen it in the Plagiarism Checker first, then add the task.']);

        // The group stays locked and no task was added.
        $this->assertNotNull($this->alpha->fresh()->finalized_at);
        $this->assertDatabaseMissing('tasks', ['title' => 'Late task']);
    }

    public function test_admin_creates_a_class_and_the_lecturer_sees_it_even_when_empty(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.classes'))
            ->assertOk()
            ->assertSee('Manage Classes')
            ->assertSee('SWE 5');

        $this->actingAs($admin)
            ->post(route('admin.classes.store'), [
                'subject_id' => $this->subject->id,
                'name' => ' SWE 9 ',
                'lecturer_id' => $this->lecturer->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Class created. The lecturer can see it now.');

        $this->assertDatabaseHas('course_classes', ['subject_id' => $this->subject->id, 'name' => 'SWE 9']);

        // The new class has no groups yet, but the lecturer already sees it.
        $this->actingAs($this->lecturer)->get(route('lecturer.dashboard'))->assertSee('SWE 9');
        $this->actingAs($this->lecturer)->get(route('lecturer.subjects.show', $this->subject))->assertSee('SWE 9');
        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 9']))
            ->assertOk()
            ->assertSee('No groups in this class yet.');

        // Another lecturer does not.
        $this->actingAs($this->otherLecturer)->get(route('lecturer.subjects.show', $this->subject))->assertDontSee('SWE 9');

        // Same name twice in one subject is refused.
        $this->actingAs($admin)
            ->post(route('admin.classes.store'), ['subject_id' => $this->subject->id, 'name' => 'SWE 9'])
            ->assertSessionHasErrors(['name' => 'This subject already has a class with that name.']);
    }

    public function test_a_lecturer_assigned_only_to_a_class_can_open_that_subject(): void
    {
        $newLecturer = User::factory()->create(['role' => 'lecturer']);
        CourseClass::create(['subject_id' => $this->otherSubject->id, 'name' => 'SWE 3', 'lecturer_id' => $newLecturer->id]);

        $this->actingAs($newLecturer)->get(route('lecturer.dashboard'))->assertSee('DBS202')->assertSee('SWE 3');
        $this->actingAs($newLecturer)->get(route('lecturer.subjects.show', $this->otherSubject))->assertOk()->assertSee('SWE 3');
        $this->actingAs($newLecturer)->get(route('lecturer.subjects.show', $this->subject))->assertForbidden();
    }

    public function test_admin_can_edit_and_delete_classes_safely(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $swe5 = CourseClass::findOrFail($this->classId('SWE 5'));

        $this->actingAs($admin)
            ->put(route('admin.classes.update', $swe5), [
                'subject_id' => $this->subject->id,
                'name' => 'SWE 5A',
                'lecturer_id' => $this->lecturer->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Class updated.');

        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 5A']))->assertSee('Alpha Team');

        // A class with groups cannot be deleted or moved to another subject.
        $this->actingAs($admin)->delete(route('admin.classes.destroy', $swe5))
            ->assertSessionHas('error', "Move or delete the class's workgroups before deleting the class.");
        $this->actingAs($admin)
            ->put(route('admin.classes.update', $swe5), ['subject_id' => $this->otherSubject->id, 'name' => 'SWE 5A'])
            ->assertSessionHasErrors('subject_id');
        $this->assertDatabaseHas('course_classes', ['id' => $swe5->id, 'subject_id' => $this->subject->id]);

        $empty = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'SWE 8']);
        $this->actingAs($admin)->delete(route('admin.classes.destroy', $empty))->assertSessionHas('status', 'Class deleted.');
        $this->assertDatabaseMissing('course_classes', ['id' => $empty->id]);

        // Only the admin manages classes.
        $this->actingAs($this->lecturer)->get(route('admin.classes'))->assertForbidden();
        $this->actingAs($this->student)->post(route('admin.classes.store'), ['subject_id' => $this->subject->id, 'name' => 'X'])->assertForbidden();
    }

    public function test_class_tiles_follow_the_figma_order(): void
    {
        foreach (['SWE 1', 'SWE 2', 'SWE 3', 'SWE 4'] as $name) {
            CourseClass::firstOrCreate(['subject_id' => $this->otherSubject->id, 'name' => $name], ['lecturer_id' => $this->lecturer->id]);
        }
        CourseClass::query()->where('subject_id', $this->otherSubject->id)->update(['lecturer_id' => $this->lecturer->id]);

        // 4 classes in 3 columns -> 2 rows, filled top to bottom.
        $this->actingAs($this->lecturer)->get(route('lecturer.subjects.show', $this->otherSubject))
            ->assertOk()
            ->assertSee('--lc-rows: 2', false)
            ->assertSeeInOrder(['SWE 1', 'SWE 2', 'SWE 3', 'SWE 4']);
    }

    public function test_admin_sets_the_class_and_the_lecturer_pages_tally(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        // Any student account can be chosen as leader (the leader is per workgroup).
        $this->actingAs($admin)->get(route('admin.workgroups'))
            ->assertOk()
            ->assertSee('Aina Student')
            ->assertSee('<th>Class</th>', false)
            ->assertSee('CBS2332 · SWE 5');

        $this->actingAs($admin)
            ->put(route('admin.workgroups.update', $this->gamma), [
                'subject_id' => $this->subject->id,
                'course_class_id' => $this->classId('SWE 5'),
                'name' => 'Gamma Team',
                'lecturer_id' => $this->lecturer->id,
                'team_leader_id' => $this->student->id,
                'member_names' => '',
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Workgroup updated.');

        $this->assertSame('SWE 5', $this->gamma->fresh()->classLabel());

        // Gamma moved from SWE 7 to SWE 5. SWE 7 still exists as an (empty) class.
        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 5']))->assertSee('Gamma Team');
        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 7']))->assertSee('No groups in this class yet.');

        // A class from another subject is refused.
        $this->actingAs($admin)
            ->put(route('admin.workgroups.update', $this->gamma), [
                'subject_id' => $this->subject->id,
                'course_class_id' => $this->classId('SWE 1', $this->otherSubject),
                'name' => 'Gamma Team',
                'team_leader_id' => $this->student->id,
            ])
            ->assertSessionHasErrors(['course_class_id' => 'Choose a class that belongs to the selected subject.']);
    }

    public function test_admin_group_without_a_lecturer_gets_the_class_lecturer(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.workgroups.store'), [
                'subject_id' => $this->subject->id,
                'course_class_id' => $this->classId('SWE 7'),
                'name' => 'Zeta Team',
                'team_leader_id' => $this->student->id,
                'member_names' => '',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('workgroups', ['name' => 'Zeta Team', 'lecturer_id' => $this->lecturer->id]);
        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 7']))->assertSee('Zeta Team');
    }
}
