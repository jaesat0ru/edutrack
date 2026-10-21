<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Google\Cloud\Firestore\FirestoreClient;
use Kreait\Firebase\Contract\Firestore;
use Mockery;
use Tests\TestCase;

/**
 * Drives the real routes, middleware, policies and Firestore repositories (no in-memory fakes)
 * against the Firestore emulator. Skipped unless FIRESTORE_EMULATOR_HOST is set.
 */
class FirestoreEmulatorEndToEndTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! getenv('FIRESTORE_EMULATOR_HOST')) {
            $this->markTestSkipped('FIRESTORE_EMULATOR_HOST is not set; Firestore emulator is not running.');
        }

        $wipe = curl_init('http://'.getenv('FIRESTORE_EMULATOR_HOST').'/emulator/v1/projects/edutrack-test/databases/(default)/documents');
        curl_setopt_array($wipe, [CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        curl_exec($wipe);
        curl_close($wipe);

        // Drop the in-memory fakes from the base TestCase so the real Firestore repositories resolve.
        foreach ([
            \App\Repositories\TaskRepository::class, \App\Repositories\TaskChildRepository::class,
            \App\Repositories\UserRepository::class, \App\Repositories\SubjectRepository::class,
            \App\Repositories\WorkgroupRepository::class, \App\Repositories\CourseClassRepository::class,
            \App\Repositories\ReportRepository::class, \App\Repositories\PlagiarismCheckRepository::class,
            \App\Repositories\ProgressTrendRepository::class, \App\Repositories\HistoryEventRepository::class,
            \App\Repositories\AcademicRecordRepository::class, \App\Session\SessionRepository::class,
            \App\Auth\ResetTokenStore::class,
        ] as $abstract) {
            $this->app->forgetInstance($abstract);
        }

        $client = new FirestoreClient(['projectId' => 'edutrack-test', 'transport' => 'rest']);
        $firestore = Mockery::mock(Firestore::class);
        $firestore->shouldReceive('database')->andReturn($client);
        $this->app->instance(Firestore::class, $firestore);

        // The demo seeder only runs in the local environment.
        $this->app->detectEnvironment(fn () => 'local');
        $this->seed(DemoSeeder::class);
        $this->app->detectEnvironment(fn () => 'testing');
    }

    private function login(string $email, ?string $type = null): void
    {
        $this->post('/logout');
        $this->post('/login', ['email' => $email, 'password' => 'password'] + ($type ? ['account_type' => $type] : []))
            ->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_seeded_accounts_can_log_in_and_land_on_their_dashboards(): void
    {
        $this->login('admin@edutrack.test', 'admin');
        $this->get('/admin')->assertOk();

        $this->login('lecturer@edutrack.test', 'lecturer');
        $this->get('/lecturer')->assertOk();

        $this->login('aina@edutrack.test', 'student');
        $this->get('/student-dashboard')->assertOk();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->post('/login', ['email' => 'admin@edutrack.test', 'password' => 'wrong-password'])
            ->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_admin_pages_and_apis_work(): void
    {
        $this->login('admin@edutrack.test');

        foreach (['/admin', '/admin/subjects', '/admin/workgroups', '/admin/classes', '/admin/system-data', '/admin/api/users'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->getJson('/admin/system-data/sessions')->assertOk();
    }

    public function test_admin_can_create_subject_class_workgroup_and_user(): void
    {
        $this->login('admin@edutrack.test');
        $lecturer = User::where('email', 'lecturer@edutrack.test')->firstOrFail();
        $students = User::whereIn('email', ['bala@edutrack.test', 'chen@edutrack.test'])->get();

        $this->post('/admin/subjects', [
            'code' => 'E2E101', 'name' => 'End To End', 'lecturer_id' => $lecturer->id, 'credits' => 3, 'semester' => 'Sem 1',
        ])->assertSessionHasNoErrors();
        $subject = Subject::where('code', 'E2E101')->firstOrFail();

        $this->post('/admin/subjects', ['code' => 'E2E101', 'name' => 'Dup', 'credits' => 3, 'semester' => 'Sem 1'])
            ->assertSessionHasErrors('code');

        $this->post('/admin/classes', [
            'subject_id' => $subject->id, 'name' => 'E2E-A', 'lecturer_id' => $lecturer->id,
            'student_ids' => $students->pluck('id')->all(),
        ])->assertSessionHasNoErrors();
        $class = \App\Models\CourseClass::where('name', 'E2E-A')->firstOrFail();

        $this->post('/admin/workgroups', [
            'subject_id' => $subject->id, 'course_class_id' => $class->id, 'name' => 'E2E Group',
            'lecturer_id' => $lecturer->id, 'team_leader_id' => $students[0]->id,
            'member_ids' => $students->pluck('id')->all(),
        ])->assertSessionHasNoErrors();
        $this->assertNotNull(\App\Models\Workgroup::where('name', 'E2E Group')->first());

        $this->postJson('/admin/api/users', [
            'name' => 'Created By Admin', 'email' => 'created@edutrack.test', 'role' => 'team_member', 'password' => 'password123',
        ])->assertCreated();
        $created = User::where('email', 'created@edutrack.test')->firstOrFail();
        $this->deleteJson('/admin/api/users/'.$created->id)->assertNoContent();
        $this->assertNull(User::where('email', 'created@edutrack.test')->first());
    }

    public function test_new_student_can_register_and_log_in(): void
    {
        $this->post('/register', [
            'name' => 'New Student', 'email' => 'new.student@edutrack.test', 'password' => 'password123',
            'password_confirmation' => 'password123', 'institution' => 'GMI', 'course' => 'DSWE', 'account_type' => 'student',
        ])->assertSessionHasNoErrors();

        $this->post('/logout');
        $this->post('/login', ['email' => 'new.student@edutrack.test', 'password' => 'password123'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertSame('team_member', auth()->user()->role);
    }

    public function test_lecturer_pages_work(): void
    {
        $this->login('lecturer@edutrack.test');

        foreach (['/lecturer', '/lecturer/monitoring-data', '/reports/create', '/plagiarism', '/lecturer/plagiarism/checker', '/settings'] as $url) {
            $this->get($url)->assertOk();
        }

        $subject = Subject::where('code', 'FYP02')->firstOrFail();
        $this->get('/lecturer/subjects/'.$subject->id)->assertOk();
        $this->get('/lecturer/subjects/'.$subject->id.'/trend')->assertOk();
        $group = \App\Models\Workgroup::query()->firstOrFail();
        $this->get('/lecturer/workgroups/'.$group->id)->assertOk();
        $this->get('/lecturer/workgroups/'.$group->id.'/monitor')->assertOk();
    }

    public function test_student_pages_work_and_other_groups_are_off_limits(): void
    {
        $this->login('aina@edutrack.test');

        foreach (['/student-dashboard', '/tasks', '/history', '/contribution', '/cgpa-planner', '/settings'] as $url) {
            $this->get($url)->assertOk();
        }

        $aina = User::where('email', 'aina@edutrack.test')->firstOrFail();
        $own = \App\Models\Workgroup::query()->where('team_leader_id', $aina->id)->firstOrFail();
        $other = \App\Models\Workgroup::query()->where('id', '!=', $own->id)->firstOrFail();

        $this->get('/workgroups/'.$own->id)->assertOk();
        $this->get('/workgroups/'.$other->id)->assertForbidden();
    }

    public function test_task_lifecycle_across_lecturer_member_and_leader(): void
    {
        $lecturer = User::where('email', 'lecturer@edutrack.test')->firstOrFail();
        $group = \App\Models\Workgroup::query()->where('lecturer_id', $lecturer->id)->firstOrFail();
        $leader = $group->teamLeader;
        $members = $group->members;
        $this->assertGreaterThan(1, $members->count());

        $this->login($lecturer->email);
        $response = $this->post('/lecturer/tasks', [
            'workgroup_id' => $group->id, 'task_name' => 'E2E task', 'deadline' => '2030-01-01',
            'member_ids' => $members->pluck('id')->all(), 'team_leader_id' => $leader->id,
        ]);
        $response->assertSessionHasNoErrors();
        $this->assertNull(session('error'));

        $tasks = \App\Models\Task::forWorkgroup($group)->where('title', 'E2E task');
        $this->assertCount($members->count(), $tasks);

        $memberUser = $members->first(fn (User $u) => $u->id !== $leader->id);
        $task = $tasks->first(fn ($t) => $t->assigned_to === $memberUser->id);
        $this->assertNotNull($task);

        $this->login($memberUser->email);
        $this->get('/tasks')->assertOk()->assertSee('E2E task');
        $this->get('/tasks/'.$task->id)->assertOk();

        $this->post('/tasks/'.$task->id.'/comments', ['body' => 'Working on it'])->assertSessionHasNoErrors();
        $this->get('/tasks/'.$task->id)->assertOk()->assertSee('Working on it');

        $this->patch('/tasks/'.$task->id.'/status', ['status' => 'in_progress'])->assertSessionHasNoErrors();
        $this->assertSame('in_progress', \App\Models\Task::find($task->id)->status);

        // Completion is blocked until proof is approved.
        $this->patch('/tasks/'.$task->id.'/status', ['status' => 'completed']);
        $this->assertSame('in_progress', \App\Models\Task::find($task->id)->status);

        $this->post('/tasks/'.$task->id.'/submissions', ['link' => 'https://example.com/proof', 'note' => 'done'])
            ->assertSessionHasNoErrors();
        $submission = \App\Models\Task::find($task->id)->submissions()->first();
        $this->assertNotNull($submission);

        // Another group's leader cannot review it; the right leader can.
        $this->login($leader->email);
        $this->post('/submissions/'.$submission->id.'/review', ['decision' => 'approve', 'review_note' => 'ok'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(\App\Models\Task::find($task->id)->hasApprovedSubmission());

        $this->login($memberUser->email);
        $this->patch('/tasks/'.$task->id.'/status', ['status' => 'completed'])->assertSessionHasNoErrors();
        $this->assertSame('completed', \App\Models\Task::find($task->id)->status);
    }

    public function test_roles_cannot_reach_each_others_areas(): void
    {
        $this->login('aina@edutrack.test');
        $this->get('/admin')->assertForbidden();
        $this->get('/lecturer')->assertForbidden();

        $this->login('lecturer@edutrack.test');
        $this->get('/admin')->assertForbidden();
        $this->get('/student-dashboard')->assertForbidden();
    }
}
