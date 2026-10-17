<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\FirestoreMirror;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FirestoreMirrorTest extends TestCase
{
    use RefreshDatabase;

    private function enableMirror(): void
    {
        config(['firebase.projects.app.credentials' => 'fake.json']);
    }

    public function test_prune_deletes_only_sql_documents_without_a_mysql_row(): void
    {
        $keep = User::factory()->create();

        $doc = function (string $id, bool $shouldDelete) {
            $mock = \Mockery::mock(\Google\Cloud\Firestore\DocumentReference::class);
            $mock->shouldReceive('id')->andReturn($id);
            $shouldDelete ? $mock->shouldReceive('delete')->once() : $mock->shouldReceive('delete')->never();

            return $mock;
        };

        $collection = \Mockery::mock(\Google\Cloud\Firestore\CollectionReference::class);
        $collection->shouldReceive('listDocuments')->andReturn([
            $doc('sql-'.$keep->id, false),
            $doc('sql-9999', true),
            $doc('legacy-doc', false),
        ]);
        $database = \Mockery::mock(\Google\Cloud\Firestore\FirestoreClient::class);
        $database->shouldReceive('collection')->with('users')->andReturn($collection);
        $firestore = \Mockery::mock(\Kreait\Firebase\Contract\Firestore::class);
        $firestore->shouldReceive('database')->andReturn($database);
        $this->app->instance(\Kreait\Firebase\Contract\Firestore::class, $firestore);

        $this->assertSame(1, app(FirestoreMirror::class)->prune('users'));
    }

    public function test_nothing_is_queued_when_firebase_is_not_configured(): void
    {
        Queue::fake();

        User::factory()->create();

        Queue::assertNothingPushed();
    }

    public function test_saving_and_deleting_models_queue_mirror_jobs(): void
    {
        $this->enableMirror();
        Queue::fake();

        $user = User::factory()->create(['role' => 'lecturer']);
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web']);
        $group = Workgroup::create(['subject_id' => $subject->id, 'name' => 'Alpha', 'lecturer_id' => $user->id]);
        $task = Task::create(['workgroup_id' => $group->id, 'title' => 'Build', 'status' => 'pending']);
        $task->delete();

        Queue::assertPushed(\App\Jobs\MirrorToFirestore::class, fn ($job) => $job->table === 'users' && $job->id === $user->id);
        Queue::assertPushed(\App\Jobs\MirrorToFirestore::class, fn ($job) => $job->table === 'workgroups' && $job->id === $group->id);
        Queue::assertPushed(\App\Jobs\MirrorToFirestore::class, fn ($job) => $job->table === 'tasks'
            && $job->id === $task->id && $job->parentId === $group->id);
    }

    public function test_a_queueing_failure_never_breaks_the_save(): void
    {
        $this->enableMirror();
        Queue::shouldReceive('push', 'pushOn', 'later', 'laterOn', 'connection', 'getConnectionName')
            ->andThrow(new \RuntimeException('queue down'));

        $user = User::factory()->create();

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_payload_never_contains_password_and_uses_typed_values(): void
    {
        $user = User::factory()->create(['email' => 'a@example.test']);
        $row = DB::table('users')->where('id', $user->id)->first();

        $payload = app(FirestoreMirror::class)->payload('users', $row);

        $this->assertArrayNotHasKey('password', $payload);
        $this->assertArrayNotHasKey('remember_token', $payload);
        $this->assertSame('a@example.test', $payload['email']);
        $this->assertSame((string) $user->id, $payload['sql_id']);
        $this->assertSame($user->id, $payload['id']);
    }

    public function test_workgroup_payload_includes_members(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $student = User::factory()->create(['role' => 'team_member', 'name' => 'Aina']);
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web']);
        $group = Workgroup::create(['subject_id' => $subject->id, 'name' => 'Alpha', 'lecturer_id' => $lecturer->id]);
        $group->members()->attach($student->id);

        $payload = app(FirestoreMirror::class)->payload('workgroups', DB::table('workgroups')->where('id', $group->id)->first());

        $this->assertSame([(string) $student->id], $payload['student_ids']);
        $this->assertSame('Aina', $payload['students'][0]['name']);
    }
}
