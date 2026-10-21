<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\AcademicRiskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementAndRiskTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_edit_subject_metadata(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $lecturer = $this->createUser(['role' => 'lecturer']);

        $this->actingAs($admin)
            ->from(route('admin.subjects'))
            ->post(route('admin.subjects.store'), [
                'code' => 'CS401',
                'name' => 'Data Systems',
                'lecturer_id' => $lecturer->id,
                'credits' => 4,
                'semester' => '2026 Semester 1',
                'description' => 'Subject description',
            ])
            ->assertRedirect(route('admin.subjects'));

        $subject = Subject::query()->where('code', 'CS401')->firstOrFail();
        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'lecturer_id' => $lecturer->id,
            'credits' => 4,
            'semester' => '2026 Semester 1',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.subjects'))
            ->assertOk()
            ->assertSee('Data Systems')
            ->assertSee('2026 Semester 1');

        $this->actingAs($admin)
            ->put(route('admin.subjects.update', $subject), [
                'code' => 'CS402',
                'name' => 'Advanced Data Systems',
                'lecturer_id' => $lecturer->id,
                'credits' => 3,
                'semester' => '2026 Semester 2',
                'description' => '',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('subjects', [
            'id' => $subject->id,
            'code' => 'CS402',
            'credits' => 3,
            'semester' => '2026 Semester 2',
        ]);
    }

    public function test_admin_workgroup_edits_keep_task_assignments_and_block_removing_assigned_members(): void
    {
        $admin = $this->createUser(['role' => 'admin']);
        $lecturer = $this->createUser(['role' => 'lecturer']);
        $leader = $this->createUser(['role' => 'team_leader', 'name' => 'A Leader']);
        $member = $this->createUser(['role' => 'team_member', 'name' => 'Z Member']);
        $firstSubject = Subject::create(['code' => 'CS410', 'name' => 'Networks']);
        $secondSubject = Subject::create(['code' => 'CS411', 'name' => 'Security']);
        $firstClass = \App\Models\CourseClass::create(['subject_id' => $firstSubject->id, 'name' => 'NET 1']);
        $secondClass = \App\Models\CourseClass::create(['subject_id' => $secondSubject->id, 'name' => 'SEC 1']);
        $firstClass->students()->attach([$leader->id, $member->id], ['subject_id' => $firstSubject->id]);
        $secondClass->students()->attach([$leader->id, $member->id], ['subject_id' => $secondSubject->id]);

        $this->actingAs($admin)
            ->from(route('admin.workgroups'))
            ->post(route('admin.workgroups.store'), [
                'subject_id' => $firstSubject->id,
                'course_class_id' => $firstClass->id,
                'name' => 'Network Team',
                'lecturer_id' => $lecturer->id,
                'team_leader_id' => $leader->id,
                'member_names' => $member->name,
            ])
            ->assertRedirect(route('admin.workgroups'));

        $workgroup = Workgroup::query()->where('name', 'Network Team')->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.workgroups'))
            ->assertOk()
            ->assertSee('Network Team')
            ->assertSee('A Leader')
            // Members are now picked from a checklist of the class roster instead of typed names.
            ->assertSee('name="member_ids[]"', false)
            ->assertDontSee('name="member_names"', false);
        $this->assertDatabaseHas('workgroup_user', ['workgroup_id' => $workgroup->id, 'user_id' => $leader->id]);
        $this->assertDatabaseHas('workgroup_user', ['workgroup_id' => $workgroup->id, 'user_id' => $member->id]);

        $task = Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $member->id,
            'title' => 'Configure router',
            'status' => 'pending',
        ]);

        $unassignedMember = $this->createUser(['role' => 'team_member']);
        $workgroup->members()->attach($unassignedMember->id);
        $this->actingAs($admin)
            ->delete(route('admin.workgroups.members.remove', $workgroup), ['user_id' => $unassignedMember->id])
            ->assertRedirect()
            ->assertSessionHas('status', 'Member removed.');
        $this->assertDatabaseMissing('workgroup_user', ['workgroup_id' => $workgroup->id, 'user_id' => $unassignedMember->id]);

        $this->actingAs($admin)
            ->from(route('admin.workgroups'))
            ->delete(route('admin.workgroups.members.remove', $workgroup), ['user_id' => $member->id])
            ->assertRedirect(route('admin.workgroups'))
            ->assertSessionHas('error');

        $this->actingAs($admin)
            ->put(route('admin.workgroups.update', $workgroup), [
                'subject_id' => $secondSubject->id,
                'course_class_id' => $secondClass->id,
                'name' => 'Security Team',
                'lecturer_id' => $lecturer->id,
                'team_leader_id' => $leader->id,
                'member_names' => $member->name,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('workgroups', [
            'id' => $workgroup->id,
            'subject_id' => $secondSubject->id,
            'name' => 'Security Team',
        ]);
        $this->assertFirestoreHas('tasks', ['id' => $task->id, 'workgroup_id' => $workgroup->id, 'assigned_to' => $member->id]);

        $this->actingAs($admin)
            ->from(route('admin.workgroups'))
            ->put(route('admin.workgroups.update', $workgroup), [
                'subject_id' => $secondSubject->id,
                'course_class_id' => $secondClass->id,
                'name' => 'Security Team',
                'lecturer_id' => $lecturer->id,
                'team_leader_id' => $leader->id,
                'member_names' => '',
            ])
            ->assertRedirect(route('admin.workgroups'))
            ->assertSessionHasErrors('member_ids');

        $this->assertDatabaseHas('workgroup_user', ['workgroup_id' => $workgroup->id, 'user_id' => $member->id]);
        $this->actingAs($admin)
            ->delete(route('admin.workgroups.destroy', $workgroup))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('workgroups', ['id' => $workgroup->id]);

        $this->actingAs($admin)
            ->delete(route('admin.subjects.destroy', $secondSubject))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('subjects', ['id' => $secondSubject->id]);
    }

    public function test_risk_thresholds_and_alerts_are_included_in_lecturer_monitoring_data(): void
    {
        $lecturer = $this->createUser(['role' => 'lecturer']);
        $leader = $this->createUser(['role' => 'team_leader', 'name' => 'Team Lead']);
        $student = $this->createUser(['role' => 'team_member', 'name' => 'At Risk Student']);
        $subject = Subject::create(['code' => 'CS420', 'name' => 'Academic Monitoring']);
        $workgroup = Workgroup::create([
            'subject_id' => $subject->id,
            'lecturer_id' => $lecturer->id,
            'team_leader_id' => $leader->id,
            'name' => 'Monitoring Team',
        ]);
        $workgroup->members()->sync([$leader->id, $student->id]);

        foreach ([1, 2] as $number) {
            Task::create([
                'workgroup_id' => $workgroup->id,
                'assigned_to' => $student->id,
                'title' => "Overdue task {$number}",
                'status' => 'in_progress',
                'due_date' => now()->subDays($number),
                'contribution_score' => 10,
            ]);
        }

        // The leader finished their part, so the group has work to compare against
        // and the student's 0% contribution counts as a warning sign.
        Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $leader->id,
            'title' => 'Leader part',
            'status' => 'completed',
            'completion_percentage' => 100,
        ]);

        AcademicRecord::create(['user_id' => $student->id, 'cgpa' => 3.20, 'recorded_at' => '2026-08-30']);
        AcademicRecord::create(['user_id' => $student->id, 'cgpa' => 3.00, 'recorded_at' => '2026-09-30']);

        $stats = $this->actingAs($lecturer)
            ->getJson(route('lecturer.workgroups.show', $workgroup))
            ->assertOk()
            ->json();
        $riskRow = collect($stats['members'])->firstWhere('id', $student->id);
        $riskAlert = collect($stats['alerts'])->firstWhere('type', 'academic_risk');

        $this->assertTrue($riskRow['academic_risk']['at_risk']);
        $this->assertSame(2, $riskRow['academic_risk']['overdue_task_count']);
        $this->assertSame(-0.2, $riskRow['academic_risk']['cgpa_change']);
        $this->assertContains('contribution is only 0% (fair share is 50%)', $riskRow['academic_risk']['reasons']);
        $this->assertSame($student->id, $riskAlert['student_id']);
        $this->assertStringContainsString('At Risk Student is at risk', $riskAlert['message']);

        $assigned = collect([
            new Task(['status' => 'in_progress', 'due_date' => now()->subDay(), 'contribution_score' => 25]),
        ]);
        $stableCgpa = collect([
            new AcademicRecord(['cgpa' => 3.00, 'recorded_at' => '2026-09-01']),
            new AcademicRecord(['cgpa' => 2.81, 'recorded_at' => '2026-09-30']),
        ]);
        $belowThreshold = app(AcademicRiskService::class)->assess($assigned, $stableCgpa);
        $this->assertFalse($belowThreshold['at_risk']);
    }

    public function test_lecturer_can_record_cgpa_history_only_for_workgroup_students(): void
    {
        $lecturer = $this->createUser(['role' => 'lecturer']);
        $student = $this->createUser(['role' => 'team_member']);
        $subject = Subject::create(['code' => 'CS430', 'name' => 'Progress']);
        $workgroup = Workgroup::create([
            'subject_id' => $subject->id,
            'lecturer_id' => $lecturer->id,
            'name' => 'Progress Team',
        ]);
        $workgroup->members()->attach($student->id);

        $this->actingAs($lecturer)
            ->postJson(route('lecturer.students.cgpa-records.store', $student), [
                'cgpa' => 3.1,
                'recorded_at' => '2026-09-30',
            ])
            ->assertCreated()
            ->assertJsonPath('record.cgpa', '3.10');

        $this->actingAs($lecturer)
            ->postJson(route('lecturer.students.cgpa-records.store', $student), [
                'cgpa' => 3.0,
                'recorded_at' => '2026-09-30',
            ])
            ->assertCreated();

        $this->assertDatabaseCount('academic_records', 1);
        $this->assertDatabaseHas('academic_records', ['user_id' => $student->id, 'cgpa' => 3.0]);
    }

    private function createUser(array $attributes): User
    {
        /** @var User $user */
        $user = User::factory()->create($attributes);

        return $user;
    }
}
