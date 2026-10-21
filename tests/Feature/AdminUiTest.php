<?php

namespace Tests\Feature;

use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_lists_users_with_status_role_subjects_and_workgroups(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'name' => 'Main Admin']);
        $lecturer = User::factory()->create(['role' => 'lecturer', 'name' => 'Sir Firdaus']);
        $student = User::factory()->create(['role' => 'team_member', 'name' => 'Aina']);
        User::factory()->create(['role' => 'team_member', 'name' => 'Old Student', 'is_active' => false]);
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Apps', 'lecturer_id' => $lecturer->id]);
        $class = CourseClass::create(['subject_id' => $subject->id, 'name' => 'SWE 5', 'lecturer_id' => $lecturer->id]);
        $class->students()->attach($student->id, ['subject_id' => $subject->id]);
        $group = Workgroup::create(['subject_id' => $subject->id, 'course_class_id' => $class->id, 'name' => 'Alpha Team', 'team_leader_id' => $student->id, 'lecturer_id' => $lecturer->id]);
        $group->members()->attach($student->id);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Search user')
            ->assertSee('Sir Firdaus')
            ->assertSee('WAD201')
            ->assertSee('Alpha Team')
            ->assertSee('admin-pill--inactive', false)
            ->assertSee('Lecturer')
            ->assertSee('Student')
            ->assertSee(route('admin.users.update', $student), false);
    }

    public function test_long_subject_lists_show_two_chips_and_a_more_button(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        foreach (['AAA101', 'BBB102', 'CCC103'] as $code) {
            Subject::create(['code' => $code, 'name' => $code, 'lecturer_id' => $lecturer->id]);
        }

        $html = $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('<span class="admin-chip">AAA101</span>', false)
            ->assertSee('<span class="admin-chip">BBB102</span>', false)
            ->assertSee('<span class="admin-chip admin-chip--extra">CCC103</span>', false)
            ->assertSee('+1')
            ->assertSee('title="AAA101, BBB102, CCC103"', false)
            ->getContent();

        $this->assertStringContainsString('id="chips-'.$lecturer->id.'-subjects"', $html);
    }

    public function test_dashboard_shows_success_notice_and_an_empty_search_message(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard', ['notice' => 'user-updated']))
            ->assertOk()
            ->assertSee('User updated.')
            ->assertSee('No users match your search.');
    }

    public function test_admin_can_deactivate_a_user_and_the_user_can_no_longer_log_in(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'team_member', 'email' => 'aina@student.gmi.edu.my']);

        $this->actingAs($admin)
            ->patchJson(route('admin.users.patch', $student), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('user.is_active', false);

        auth()->logout();

        $this->from(route('login'))
            ->post(route('login'), ['email' => 'aina@student.gmi.edu.my', 'password' => 'password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_deactivated_user_who_is_still_signed_in_is_signed_out(): void
    {
        $student = User::factory()->create(['role' => 'team_member']);
        $student->update(['is_active' => false]);

        $this->actingAs($student->fresh())
            ->get(route('student-dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patchJson(route('admin.users.patch', $admin), ['is_active' => false])
            ->assertStatus(409);

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true]);
    }

    public function test_workgroup_can_be_created_from_the_class_roster_without_choosing_a_subject(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $leader = User::factory()->create(['role' => 'team_member', 'name' => 'Leader']);
        $member = User::factory()->create(['role' => 'team_member', 'name' => 'Member']);
        $subject = Subject::create(['code' => 'DBS202', 'name' => 'Databases']);
        $class = CourseClass::create(['subject_id' => $subject->id, 'name' => 'SWE 5']);
        $class->students()->attach([$leader->id, $member->id], ['subject_id' => $subject->id]);

        $this->actingAs($admin)
            ->get(route('admin.workgroups'))
            ->assertOk()
            ->assertSee('id="class-rosters"', false)
            ->assertSee('Choose a class first to see its students.');

        $this->actingAs($admin)
            ->from(route('admin.workgroups'))
            ->post(route('admin.workgroups.store'), [
                'name' => 'Beta Team',
                'course_class_id' => $class->id,
                'team_leader_id' => $leader->id,
                'member_ids' => [$member->id],
            ])
            ->assertRedirect(route('admin.workgroups'))
            ->assertSessionHasNoErrors();

        $group = Workgroup::query()->where('name', 'Beta Team')->firstOrFail();
        $this->assertSame($subject->id, (int) $group->subject_id);
        $this->assertEqualsCanonicalizing([$leader->id, $member->id], $group->members()->pluck('users.id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_subject_class_and_workgroup_tables_have_filters_semester_and_icon_actions(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'team_member']);
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Apps', 'semester' => 'Sem 5']);
        $class = CourseClass::create(['subject_id' => $subject->id, 'name' => 'SWE 5']);
        Workgroup::create(['subject_id' => $subject->id, 'course_class_id' => $class->id, 'name' => 'Alpha Team', 'team_leader_id' => $student->id]);

        $this->actingAs($admin)->get(route('admin.subjects'))
            ->assertOk()
            ->assertSee('data-table-filters="subjects-table"', false)
            ->assertSee('data-semester="sem 5"', false)
            ->assertSee('admin-icon-btn--delete', false)
            ->assertSee('No subjects match your search.');

        $this->actingAs($admin)->get(route('admin.classes'))
            ->assertOk()
            ->assertSee('data-table-filters="classes-table"', false)
            ->assertSee('data-subject="'.$subject->id.'"', false)
            ->assertSee('Sem 5')
            ->assertSee('admin-icon-btn--edit', false);

        $this->actingAs($admin)->get(route('admin.workgroups'))
            ->assertOk()
            ->assertSee('data-table-filters="workgroups-table"', false)
            ->assertSee('data-class="'.$class->id.'"', false)
            ->assertSee('data-semester="sem 5"', false)
            ->assertSee('No workgroups match your search.');
    }

    public function test_workgroup_form_warns_when_the_class_has_no_students(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $leader = User::factory()->create(['role' => 'team_member']);
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Apps']);
        $class = CourseClass::create(['subject_id' => $subject->id, 'name' => 'SWE 5']);
        $group = Workgroup::create(['subject_id' => $subject->id, 'course_class_id' => $class->id, 'name' => 'Alpha Team', 'team_leader_id' => $leader->id]);
        $group->members()->attach($leader->id);

        $this->actingAs($admin)->get(route('admin.workgroups'))
            ->assertOk()
            ->assertSee('This class has no students yet.')
            ->assertSee('Not in class');

        // Saving a member who is not on the class roster is refused with a clear message.
        $this->actingAs($admin)
            ->from(route('admin.workgroups'))
            ->put(route('admin.workgroups.update', $group), [
                'name' => 'Alpha Team',
                'course_class_id' => $class->id,
                'team_leader_id' => $leader->id,
                'member_ids' => [$leader->id],
            ])
            ->assertSessionHasErrors('member_ids');
        $this->assertDatabaseHas('workgroup_user', ['workgroup_id' => $group->id, 'user_id' => $leader->id]);
    }

    public function test_app_uses_malaysia_time(): void
    {
        $this->assertSame('Asia/Kuala_Lumpur', config('app.timezone'));
    }

    public function test_admin_can_create_a_workgroup_without_a_leader_and_the_lecturer_picks_one_later(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $first = User::factory()->create(['role' => 'team_member']);
        $second = User::factory()->create(['role' => 'team_member']);
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Apps']);
        $class = CourseClass::create(['subject_id' => $subject->id, 'name' => 'SWE 5', 'lecturer_id' => $lecturer->id]);
        $class->students()->attach([$first->id, $second->id], ['subject_id' => $subject->id]);

        $this->actingAs($admin)->get(route('admin.workgroups'))
            ->assertOk()
            ->assertSee('The lecturer picks the leader when assigning a task.');

        $this->actingAs($admin)
            ->from(route('admin.workgroups'))
            ->post(route('admin.workgroups.store'), [
                'name' => 'Gamma Team',
                'course_class_id' => $class->id,
                'member_ids' => [$first->id, $second->id],
            ])
            ->assertRedirect(route('admin.workgroups'))
            ->assertSessionHasNoErrors();

        $group = Workgroup::query()->where('name', 'Gamma Team')->firstOrFail();
        $this->assertNull($group->team_leader_id);
        $this->assertSame($lecturer->id, (int) $group->lecturer_id);
        $this->assertSame(2, $group->members()->count());

        // The lecturer then chooses the leader when assigning a task.
        $this->actingAs($lecturer)
            ->post(route('lecturer.tasks.store'), [
                'workgroup_id' => $group->id,
                'task_name' => 'Design database',
                'member_ids' => [$first->id, $second->id],
                'team_leader_id' => $second->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($second->id, (int) $group->fresh()->team_leader_id);
    }

    public function test_lecturer_popups_use_checklists_and_take_the_subject_from_the_class(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $student = User::factory()->create(['role' => 'team_member', 'name' => 'Checklist Student']);
        $subject = Subject::create(['code' => 'DBS202', 'name' => 'Databases']);
        $class = CourseClass::create(['subject_id' => $subject->id, 'name' => 'SWE 5', 'lecturer_id' => $lecturer->id]);
        $class->students()->attach($student->id, ['subject_id' => $subject->id]);

        $this->actingAs($lecturer)->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('type="checkbox" name="workgroup_member_ids[]"', false)
            ->assertSee('id="task-picker"', false)
            ->assertSee('Checklist Student')
            ->assertDontSee('name="subject_name"', false)
            ->assertDontSee('+ Add another student');

        $this->actingAs($lecturer)
            ->post(route('lecturer.workgroups.store'), [
                'name' => 'Delta Team',
                'course_class_id' => $class->id,
                'workgroup_member_ids' => [$student->id],
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHasNoErrors();

        $group = Workgroup::query()->where('name', 'Delta Team')->firstOrFail();
        $this->assertSame($subject->id, (int) $group->subject_id);
        $this->assertSame(1, Subject::count());

        $this->actingAs($lecturer)->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('data-workgroup-id="'.$group->id.'"', false)
            ->assertSee('name="team_leader_id" value="'.$student->id.'"', false);
    }

    public function test_failed_subject_save_reopens_its_modal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->from(route('admin.subjects'))
            ->post(route('admin.subjects.store'), ['_modal' => 'create-subject', 'code' => '', 'name' => ''])
            ->assertRedirect(route('admin.subjects'))
            ->assertSessionHasErrors('code');

        $this->actingAs($admin)
            ->get(route('admin.subjects'))
            ->assertOk()
            ->assertSee('data-open-modal="create-subject"', false);
    }

    public function test_system_data_buttons_are_wired_to_real_actions(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.system-data'))
            ->assertOk()
            ->assertSee('href="'.route('admin.system-data.backup').'"', false)
            ->assertSee('action="'.route('admin.system-data.clear-logs').'"', false)
            ->assertSee('data-sys-sessions="'.route('admin.system-data.sessions').'"', false)
            ->assertSee('data-sys-logs="'.route('admin.system-data.logs').'"', false)
            ->assertSee('No report files yet');
    }
}
