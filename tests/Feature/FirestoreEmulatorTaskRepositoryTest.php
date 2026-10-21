<?php

namespace Tests\Feature;

use App\Repositories\FirestoreTaskChildRepository;
use App\Repositories\FirestoreTaskRepository;
use App\Repositories\TaskChildRepository;
use App\Repositories\TaskRepository;
use Google\Cloud\Firestore\FirestoreClient;
use Kreait\Firebase\Contract\Firestore;
use Mockery;
use PHPUnit\Framework\TestCase;
use Tests\Support\TaskChildRepositoryContract;
use Tests\Support\TaskRepositoryContract;

/**
 * Runs both repository contracts against a real Firestore emulator.
 * Skipped unless FIRESTORE_EMULATOR_HOST is set, e.g. "127.0.0.1:8080"
 * (start it with `firebase emulators:start --only firestore`).
 */
class FirestoreEmulatorTaskRepositoryTest extends TestCase
{
    use TaskChildRepositoryContract;
    use TaskRepositoryContract;

    private ?Firestore $firestore = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (! getenv('FIRESTORE_EMULATOR_HOST')) {
            $this->markTestSkipped('FIRESTORE_EMULATOR_HOST is not set; Firestore emulator is not running.');
        }

        $client = new FirestoreClient(['projectId' => 'edutrack-test', 'transport' => 'rest']);
        $this->firestore = Mockery::mock(Firestore::class);
        $this->firestore->shouldReceive('database')->andReturn($client);
    }

    protected function repository(): TaskRepository
    {
        return new FirestoreTaskRepository($this->firestore);
    }

    protected function children(): TaskChildRepository
    {
        return new FirestoreTaskChildRepository($this->firestore);
    }
}
