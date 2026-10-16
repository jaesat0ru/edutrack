<?php

namespace Tests\Unit;

use App\Models\Subject;
use App\Models\Workgroup;
use App\Services\FirestoreWorkgroupStore;
use Google\Cloud\Firestore\CollectionReference;
use Google\Cloud\Firestore\DocumentReference;
use Google\Cloud\Firestore\DocumentSnapshot;
use Google\Cloud\Firestore\FirestoreClient;
use Kreait\Firebase\Contract\Firestore;
use Mockery;
use Tests\TestCase;

class FirestoreWorkgroupStoreTest extends TestCase
{
    public function test_workgroup_document_contains_subject_students_lecturer_and_workgroup_id(): void
    {
        $workgroup = new Workgroup([
            'name' => 'Research Team',
            'subject_id' => 8,
            'lecturer_id' => 3,
        ]);
        $workgroup->setAttribute('id', 15);
        $subject = new Subject([
            'name' => 'Research Methods',
            'code' => 'RS101',
        ]);
        $subject->setAttribute('id', 8);

        $snapshot = Mockery::mock(DocumentSnapshot::class);
        $snapshot->shouldReceive('exists')->once()->andReturn(false);

        $document = Mockery::mock(DocumentReference::class);
        $document->shouldReceive('snapshot')->once()->andReturn($snapshot);
        $document->shouldReceive('set')
            ->once()
            ->with(Mockery::on(fn (array $data): bool => (
                $data['workgroup_id'] === '15'
                && $data['name'] === 'Research Team'
                && $data['subject']['name'] === 'Research Methods'
                && $data['students'][0]['student_id'] === '22'
                && $data['student_ids'] === ['22']
                && $data['lecturer_id'] === '3'
            )));

        $collection = Mockery::mock(CollectionReference::class);
        $collection->shouldReceive('document')->once()->with('sql-15')->andReturn($document);

        $database = Mockery::mock(FirestoreClient::class);
        $database->shouldReceive('collection')->once()->with('workgroups')->andReturn($collection);

        $firestore = Mockery::mock(Firestore::class);
        $firestore->shouldReceive('database')->once()->andReturn($database);

        (new FirestoreWorkgroupStore($firestore))->create($workgroup, $subject, [
            ['student_id' => '22', 'name' => 'Sample Student', 'email' => 'student@example.test'],
        ]);
    }
}
