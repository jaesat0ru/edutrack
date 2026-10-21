<?php

namespace Tests\Feature;

use App\Services\FirestoreNumericIdGenerator;
use Google\Cloud\Firestore\FirestoreClient;
use Kreait\Firebase\Contract\Firestore;
use Mockery;
use PHPUnit\Framework\TestCase;

abstract class FirestoreEmulatorRepositoryTestCase extends TestCase
{
    protected ?Firestore $firestore = null;

    protected ?FirestoreNumericIdGenerator $ids = null;

    protected function setUp(): void
    {
        parent::setUp();

        if (! getenv('FIRESTORE_EMULATOR_HOST')) {
            $this->markTestSkipped('FIRESTORE_EMULATOR_HOST is not set; Firestore emulator is not running.');
        }

        // The emulator keeps data between tests; wipe it so every test starts empty.
        $wipe = curl_init('http://'.getenv('FIRESTORE_EMULATOR_HOST').'/emulator/v1/projects/edutrack-test/databases/(default)/documents');
        curl_setopt_array($wipe, [CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        curl_exec($wipe);
        curl_close($wipe);

        $client = new FirestoreClient(['projectId' => 'edutrack-test', 'transport' => 'rest']);
        $this->firestore = Mockery::mock(Firestore::class);
        $this->firestore->shouldReceive('database')->andReturn($client);
        $this->ids = new FirestoreNumericIdGenerator($this->firestore);
    }
}
