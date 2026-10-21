<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SystemDataController;
use App\Models\CourseClass;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPolishTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin', 'name' => 'Main Admin']);
    }

    public function test_tests_never_write_to_the_real_security_log(): void
    {
        $realLog = storage_path('logs/security-'.now()->format('Y-m-d').'.log');
        $before = is_file($realLog) ? filesize($realLog) : null;
        $student = User::factory()->create(['email' => 'log@example.test']);

        $this->post(route('login'), ['email' => 'log@example.test', 'password' => 'password']);

        clearstatcache();
        $this->assertSame($before, is_file($realLog) ? filesize($realLog) : null);
        $this->assertStringContainsString('framework', SystemDataController::securityLogFile(now()->format('Y-m-d')));
        $this->assertNotNull($student);
    }

    public function test_security_log_shows_names_and_plain_events_for_a_chosen_day(): void
    {
        $person = User::factory()->create(['name' => 'Aina', 'email' => 'aina@example.test']);
        $file = SystemDataController::securityLogFile('2026-10-01');
        @mkdir(dirname($file), 0775, true);
        file_put_contents($file, implode("\n", [
            '[2026-10-01 09:00:00] local.INFO: login_succeeded {"user_id":'.$person->id.'}',
            '[2026-10-01 09:05:00] local.NOTICE: login_failed {"email_fingerprint":"abc"}',
        ])."\n");

        try {
            $this->actingAs($this->admin)
                ->getJson(route('admin.system-data.logs', ['date' => '2026-10-01']))
                ->assertOk()
                ->assertJsonPath('date', '2026-10-01')
                ->assertJsonPath('rows.0.event', 'Failed login (wrong email or password)')
                ->assertJsonPath('rows.0.warning', true)
                ->assertJsonPath('rows.1.event', 'Login succeeded')
                ->assertJsonPath('rows.1.user', 'Aina (aina@example.test)')
                ->assertJsonFragment(['2026-10-01']);
        } finally {
            @unlink($file);
        }
    }

    public function test_dashboard_has_an_add_user_form(): void
    {
        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('+ Add user')
            ->assertSee('data-url="'.route('admin.users.store').'"', false);

        $this->actingAs($this->admin)
            ->postJson(route('admin.users.store'), [
                'name' => 'New Lecturer', 'email' => 'new.lecturer@gmi.edu.my', 'role' => 'lecturer',
                'password' => 'secret-pass-1', 'institution' => 'German-Malaysian Institute', 'course' => null,
            ])
            ->assertCreated();
        $this->assertTrue(User::where('email', 'new.lecturer@gmi.edu.my')->first()->fresh()->is_active);

        $this->actingAs($this->admin)->get(route('admin.dashboard', ['notice' => 'user-created']))
            ->assertSee('User created.');
    }

    public function test_deactivated_people_are_hidden_from_pickers_unless_already_chosen(): void
    {
        $active = User::factory()->create(['role' => 'team_member', 'name' => 'Active Student']);
        $gone = User::factory()->create(['role' => 'team_member', 'name' => 'Gone Student', 'is_active' => false]);
        User::factory()->create(['role' => 'lecturer', 'name' => 'Gone Lecturer', 'is_active' => false]);
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Apps', 'semester' => 'Sem 5']);

        // Not in any class yet: the deactivated student is not offered.
        $this->actingAs($this->admin)->get(route('admin.classes'))
            ->assertSee('Active Student')
            ->assertDontSee('Gone Student')
            ->assertDontSee('Gone Lecturer');

        // Already in a class: still shown there, tagged, so editing does not drop them.
        $class = CourseClass::create(['subject_id' => $subject->id, 'name' => 'SWE 5']);
        $class->students()->attach([$active->id, $gone->id], ['subject_id' => $subject->id]);

        $this->actingAs($this->admin)->get(route('admin.classes'))
            ->assertSee('Gone Student')
            ->assertSee('Inactive');

        $this->actingAs($this->admin)->get(route('admin.subjects'))
            ->assertDontSee('Gone Lecturer');
    }

    public function test_semester_is_a_dropdown_that_keeps_an_older_custom_value(): void
    {
        Subject::create(['code' => 'OLD1', 'name' => 'Old Subject', 'semester' => '2026 Semester 1']);

        $this->actingAs($this->admin)->get(route('admin.subjects'))
            ->assertSee('<select class="admin-modal__input" name="semester" required>', false)
            ->assertSee('<option value="Sem 8"', false)
            ->assertSee('<option value="2026 Semester 1" selected', false);
    }

    public function test_workgroups_warn_about_a_missing_lecturer_and_shorten_long_member_lists(): void
    {
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Apps']);
        $class = CourseClass::create(['subject_id' => $subject->id, 'name' => 'SWE 5']);
        $students = User::factory()->count(5)->create(['role' => 'team_member']);
        $class->students()->attach($students->pluck('id'), ['subject_id' => $subject->id]);
        $group = Workgroup::create(['subject_id' => $subject->id, 'course_class_id' => $class->id, 'name' => 'Big Team']);
        $group->members()->attach($students->pluck('id'));

        $this->actingAs($this->admin)->get(route('admin.workgroups'))
            ->assertOk()
            ->assertSee('No lecturer')
            ->assertSee('data-has-lecturer="0"', false)
            ->assertSee('data-no-lecturer-hint', false)
            ->assertSee('+2 more');
    }
}
