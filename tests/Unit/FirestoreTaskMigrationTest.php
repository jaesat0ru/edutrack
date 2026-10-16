<?php

namespace Tests\Unit;

use App\Services\FirestoreTaskMigration;
use App\Services\FirestoreTaskStore;
use Google\Cloud\Firestore\CollectionReference;
use Google\Cloud\Firestore\DocumentReference;
use Google\Cloud\Firestore\DocumentSnapshot;
use Google\Cloud\Firestore\FirestoreClient;
use Kreait\Firebase\Contract\Firestore;
use Mockery;
use Tests\TestCase;

class FirestoreTaskMigrationTest extends TestCase
{
    public function test_tasks_are_written_under_the_resolved_workgroup_before_sources_are_deleted(): void
    {
        $sourceData = [
            'name' => 'Prepare proposal',
            'deadline' => '2026-11-10T14:30:00+00:00',
            'group_id' => 'group-1',
            'group_name' => 'Project Group',
            'assigned_students' => [
                ['student_id' => 'student-1', 'name' => 'Student Example', 'role' => 'team_leader'],
            ],
            'lecturer_id' => 'lecturer-1',
        ];

        $sourceSnapshot = Mockery::mock(DocumentSnapshot::class);
        $sourceSnapshot->shouldReceive('id')->times(3)->andReturn('task-1');
        $sourceSnapshot->shouldReceive('data')->once()->andReturn($sourceData);

        $sourceDocument = Mockery::mock(DocumentReference::class);
        $sourceDocument->shouldReceive('delete')->once()->ordered();

        $sourceCollection = Mockery::mock(CollectionReference::class);
        $sourceCollection->shouldReceive('documents')->once()->andReturn([$sourceSnapshot]);
        $sourceCollection->shouldReceive('document')->once()->with('task-1')->andReturn($sourceDocument);

        $groupSnapshot = Mockery::mock(DocumentSnapshot::class);
        $groupSnapshot->shouldReceive('exists')->once()->andReturn(true);
        $groupSnapshot->shouldReceive('id')->once()->andReturn('group-1');
        $groupSnapshot->shouldReceive('data')->once()->andReturn([
            'name' => 'Project Group',
            'team_leader_id' => 'student-1',
        ]);

        $groupDocument = Mockery::mock(DocumentReference::class);
        $groupDocument->shouldReceive('snapshot')->once()->andReturn($groupSnapshot);

        $workgroupCollection = Mockery::mock(CollectionReference::class);
        $workgroupCollection->shouldReceive('document')->once()->with('group-1')->andReturn($groupDocument);

        $database = Mockery::mock(FirestoreClient::class);
        $database->shouldReceive('collection')->once()->with('Tasks')->andReturn($sourceCollection);
        $database->shouldReceive('collection')->once()->with('workgroups')->andReturn($workgroupCollection);

        $firestore = Mockery::mock(Firestore::class);
        $firestore->shouldReceive('database')->once()->andReturn($database);

        $taskStore = Mockery::mock(FirestoreTaskStore::class);
        $taskStore->shouldReceive('put')
            ->once()
            ->with('group-1', 'task-1', Mockery::on(fn (array $data): bool => (
                $data['task_name'] === 'Prepare proposal'
                && $data['workgroup_id'] === 'group-1'
                && $data['members'][0]['student_id'] === 'student-1'
                && $data['leader_id'] === 'student-1'
                && $data['status'] === 'pending'
            )))
            ->ordered();

        $migration = new FirestoreTaskMigration($firestore, $taskStore);

        $this->assertSame(1, $migration->transfer());
    }
}
