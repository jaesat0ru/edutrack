<?php

namespace Tests\Feature;

use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCourseClassStudentsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $student;
    private Subject $subject;
    private Subject $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->student = User::factory()->create(['role' => 'team_member']);
        $this->subject = Subject::create(['code' => 'AA100', 'name' => 'Alpha']);
        $this->other = Subject::create(['code' => 'BB100', 'name' => 'Beta']);
    }

    public function test_students_are_saved_with_the_class(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), [
                'subject_id' => $this->subject->id,
                'name' => 'C1',
                'student_ids' => [$this->student->id],
            ])
            ->assertSessionHasNoErrors();

        $class = CourseClass::where('name', 'C1')->firstOrFail();
        $this->assertSame([$this->student->id], $class->rosterIds());
    }

    public function test_student_cannot_be_in_two_classes_of_the_same_subject(): void
    {
        $first = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'C1']);
        $first->students()->attach($this->student->id, ['subject_id' => $this->subject->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), [
                'subject_id' => $this->subject->id,
                'name' => 'C2',
                'student_ids' => [$this->student->id],
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseMissing('course_classes', ['name' => 'C2']);
    }

    public function test_student_can_join_classes_of_different_subjects(): void
    {
        $first = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'C1']);
        $first->students()->attach($this->student->id, ['subject_id' => $this->subject->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), [
                'subject_id' => $this->other->id,
                'name' => 'D1',
                'student_ids' => [$this->student->id],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('course_class_user', 2);
    }

    public function test_non_students_are_rejected(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);

        $this->actingAs($this->admin)
            ->post(route('admin.classes.store'), [
                'subject_id' => $this->subject->id,
                'name' => 'C1',
                'student_ids' => [$lecturer->id],
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseMissing('course_classes', ['name' => 'C1']);
    }

    public function test_removing_a_student_detaches_them_from_class_workgroups(): void
    {
        $class = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'C1']);
        $class->students()->attach($this->student->id, ['subject_id' => $this->subject->id]);
        $group = Workgroup::create(['name' => 'G', 'subject_id' => $this->subject->id, 'course_class_id' => $class->id]);
        $group->members()->attach($this->student->id);

        $this->actingAs($this->admin)
            ->put(route('admin.classes.update', $class), [
                'subject_id' => $this->subject->id,
                'name' => 'C1',
                'student_ids' => [],
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('course_class_user', ['user_id' => $this->student->id]);
        $this->assertDatabaseMissing('workgroup_user', ['user_id' => $this->student->id]);
    }

    public function test_removal_is_blocked_when_student_leads_a_workgroup(): void
    {
        $class = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'C1']);
        $class->students()->attach($this->student->id, ['subject_id' => $this->subject->id]);
        Workgroup::create(['name' => 'G', 'subject_id' => $this->subject->id, 'course_class_id' => $class->id, 'team_leader_id' => $this->student->id]);

        $this->actingAs($this->admin)
            ->put(route('admin.classes.update', $class), [
                'subject_id' => $this->subject->id,
                'name' => 'C1',
                'student_ids' => [],
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('course_class_user', ['user_id' => $this->student->id]);
    }

    public function test_admin_workgroup_requires_class_and_roster_membership(): void
    {
        $class = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'C1']);

        $this->actingAs($this->admin)
            ->post(route('admin.workgroups.store'), [
                'subject_id' => $this->subject->id,
                'name' => 'NoClass',
                'team_leader_id' => $this->student->id,
                'member_names' => '',
            ])
            ->assertSessionHasErrors('course_class_id');

        $this->actingAs($this->admin)
            ->post(route('admin.workgroups.store'), [
                'subject_id' => $this->subject->id,
                'course_class_id' => $class->id,
                'name' => 'Outsider',
                'team_leader_id' => $this->student->id,
                'member_names' => '',
            ])
            ->assertSessionHasErrors();

        $this->assertDatabaseMissing('workgroups', ['name' => 'Outsider']);
    }
}
