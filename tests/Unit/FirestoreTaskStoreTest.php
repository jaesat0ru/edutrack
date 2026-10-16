<?php

namespace Tests\Unit;

use App\Models\Workgroup;
use App\Services\FirestoreTaskStore;
use Google\Cloud\Firestore\CollectionReference;
use Google\Cloud\Firestore\DocumentReference;
use Google\Cloud\Firestore\DocumentSnapshot;
use Google\Cloud\Firestore\FirestoreClient;
use Kreait\Firebase\Contract\Firestore;
use Mockery;
use Tests\TestCase;

class FirestoreTaskStoreTest extends TestCase
{
    public function test_task_is_created_in_the_top_level_tasks_collection(): void
    {
        $workgroup = new Workgroup(['name' => 'Project Group', 'subject_id' => 5]);
        $workgroup->setAttribute('id', 12);
        $workgroup->setAttribute('lecturer_id', 4);
        $workgroup->setRelation('members', collect());

        $snapshot = Mockery::mock(DocumentSnapshot::class);
        $snapshot->shouldReceive('exists')->once()->andReturn(true);
        $snapshot->shouldReceive('data')->once()->andReturn(['workgroup_id' => '12']);

        $taskDocument = Mockery::mock(DocumentReference::class);
        $taskDocument->shouldReceive('id')->once()->andReturn('task-document');
        $taskDocument->shouldReceive('set')
            ->once()
            ->with(Mockery::on(fn (array $data): bool => (
                $data['task_id'] === 'task-document'
                && $data['title'] === 'Prepare proposal'
                && $data['assigned_to'][0]['student_id'] === '8'
                && $data['assigned_to'][0]['role'] === 'team_leader'
                && $data['due_date'] === null
                && $data['task_name'] === 'Prepare proposal'
                && $data['team_leader_id'] === '8'
                && $data['members'][0]['role'] === 'team_leader'
                && $data['status'] === 'pending'
                && $data['workgroup_id'] === '12'
                && $data['workgroup_document_id'] === 'sql-12'
            )));

        $groupDocument = Mockery::mock(DocumentReference::class);
        $groupDocument->shouldReceive('snapshot')->once()->andReturn($snapshot);
        $groupDocument->shouldReceive('set')
            ->once()
            ->with([
                'workgroup_id' => '12',
                'sql_workgroup_id' => '12',
                'name' => 'Project Group',
                'subject_id' => '5',
                'lecturer_id' => '4',
                'students' => [],
                'student_ids' => [],
            ], ['merge' => true]);
        $workgroups = Mockery::mock(CollectionReference::class);
        $workgroups->shouldReceive('document')->once()->with('sql-12')->andReturn($groupDocument);

        $taskCollection = Mockery::mock(CollectionReference::class);
        $taskCollection->shouldReceive('newDocument')->once()->andReturn($taskDocument);

        $database = Mockery::mock(FirestoreClient::class);
        $database->shouldReceive('collection')->once()->with('workgroups')->andReturn($workgroups);
        $database->shouldReceive('collection')->once()->with('tasks')->andReturn($taskCollection);

        $firestore = Mockery::mock(Firestore::class);
        $firestore->shouldReceive('database')->once()->andReturn($database);

        $taskId = (new FirestoreTaskStore($firestore))->create($workgroup, [
            'title' => 'Prepare proposal',
            'assigned_to' => [['student_id' => '8', 'name' => 'Student Example', 'role' => 'team_leader']],
            'due_date' => null,
            'task_name' => 'Prepare proposal',
            'deadline' => null,
            'members' => [['student_id' => '8', 'name' => 'Student Example', 'role' => 'team_leader']],
            'member_ids' => ['8'],
            'team_leader_id' => '8',
            'team_leader' => ['student_id' => '8', 'name' => 'Student Example', 'role' => 'team_leader'],
            'status' => 'pending',
            'lecturer_id' => '4',
            'created_at' => '2026-10-15T00:00:00+00:00',
        ]);

        $this->assertSame('task-document', $taskId);
    }
}
