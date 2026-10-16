<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\FirestoreWorkgroupCatalog;
use Google\Cloud\Firestore\CollectionReference;
use Google\Cloud\Firestore\DocumentSnapshot;
use Google\Cloud\Firestore\FirestoreClient;
use Kreait\Firebase\Contract\Firestore;
use Mockery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

class FirestoreWorkgroupCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_includes_only_sql_workgroups_with_firestore_documents(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $subject = Subject::create(['code' => 'CS101', 'name' => 'Computer Science']);
        $firstGroup = Workgroup::create([
            'subject_id' => $subject->id,
            'name' => 'Workgroup 1',
            'lecturer_id' => $lecturer->id,
        ]);
        $secondGroup = Workgroup::create([
            'subject_id' => $subject->id,
            'name' => 'Research Group',
            'lecturer_id' => $lecturer->id,
        ]);
        $sqlOnlyGroup = Workgroup::create([
            'subject_id' => $subject->id,
            'name' => 'SQL Only Group',
            'lecturer_id' => $lecturer->id,
        ]);

        $teamAlpha = Mockery::mock(DocumentSnapshot::class);
        $teamAlpha->shouldReceive('id')->once()->andReturn('team-alpha');
        $teamAlpha->shouldReceive('data')->once()->andReturn([
            'name' => 'Workgroup 1',
            'subject' => ['code' => 'CS101'],
        ]);

        $sqlGroup = Mockery::mock(DocumentSnapshot::class);
        $sqlGroup->shouldReceive('id')->once()->andReturn('sql-'.$secondGroup->id);
        $sqlGroup->shouldReceive('data')->once()->andReturn(['workgroup_id' => (string) $secondGroup->id]);

        $documents = Mockery::mock(CollectionReference::class);
        $documents->shouldReceive('documents')->once()->andReturn([$teamAlpha, $sqlGroup]);

        $database = Mockery::mock(FirestoreClient::class);
        $database->shouldReceive('collection')->once()->with('workgroups')->andReturn($documents);

        $firestore = Mockery::mock(Firestore::class);
        $firestore->shouldReceive('database')->once()->andReturn($database);
        $this->app->instance(Firestore::class, $firestore);

        $result = app(FirestoreWorkgroupCatalog::class)->existingInFirestore(
            Workgroup::query()->with('subject')->get(),
        );

        $this->assertSame(
            [$firstGroup->id, $secondGroup->id],
            $result->pluck('id')->all(),
        );
        $this->assertFalse($result->contains('id', $sqlOnlyGroup->id));
    }

    public function test_catalog_does_not_match_one_firestore_document_to_multiple_sql_groups(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $subject = Subject::create(['code' => 'CS101', 'name' => 'Computer Science']);
        $firstGroup = Workgroup::create([
            'subject_id' => $subject->id,
            'name' => 'Repeated Name',
            'lecturer_id' => $lecturer->id,
        ]);
        $secondGroup = Workgroup::create([
            'subject_id' => $subject->id,
            'name' => 'Repeated Name',
            'lecturer_id' => $lecturer->id,
        ]);

        $document = Mockery::mock(DocumentSnapshot::class);
        $document->shouldReceive('id')->once()->andReturn('repeated-name');
        $document->shouldReceive('data')->once()->andReturn([
            'name' => 'Repeated Name',
            'subject' => ['code' => 'CS101'],
            'lecturer_id' => (string) $lecturer->id,
        ]);

        $documents = Mockery::mock(CollectionReference::class);
        $documents->shouldReceive('documents')->once()->andReturn([$document]);

        $database = Mockery::mock(FirestoreClient::class);
        $database->shouldReceive('collection')->once()->with('workgroups')->andReturn($documents);

        $firestore = Mockery::mock(Firestore::class);
        $firestore->shouldReceive('database')->once()->andReturn($database);
        $this->app->instance(Firestore::class, $firestore);

        $result = app(FirestoreWorkgroupCatalog::class)->existingInFirestore(
            Workgroup::query()->with('subject')->whereIn('id', [$firstGroup->id, $secondGroup->id])->get(),
        );

        $this->assertCount(1, $result);
    }

    public function test_catalog_returns_all_sql_workgroups_when_firestore_throws(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $subject = Subject::create(['code' => 'CS101', 'name' => 'Computer Science']);
        $groups = collect([
            Workgroup::create([
                'subject_id' => $subject->id,
                'name' => 'SQL Group One',
                'lecturer_id' => $lecturer->id,
            ]),
            Workgroup::create([
                'subject_id' => $subject->id,
                'name' => 'SQL Group Two',
                'lecturer_id' => $lecturer->id,
            ]),
        ]);

        $firestore = Mockery::mock(Firestore::class);
        $firestore->shouldReceive('database')->once()->andThrow(new RuntimeException('Firestore unavailable'));
        $this->app->instance(Firestore::class, $firestore);
        Log::spy();

        $result = app(FirestoreWorkgroupCatalog::class)->existingInFirestore($groups);

        $this->assertSame($groups->pluck('id')->all(), $result->pluck('id')->all());
        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, 'Firestore workgroup catalog failed'));
    }
}
