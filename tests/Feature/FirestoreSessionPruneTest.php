<?php

namespace Tests\Feature;

use App\Session\FirestoreSessionRepository;

class FirestoreSessionPruneTest extends FirestoreEmulatorRepositoryTestCase
{
    public function test_prune_deletes_only_expired_sessions(): void
    {
        $repository = new FirestoreSessionRepository($this->firestore);

        foreach (['a', 'b', 'c'] as $id) {
            $repository->save($id, ['payload' => '', 'user_id' => null, 'last_activity' => time() - 99999]);
        }
        $repository->save('fresh', ['payload' => '', 'user_id' => null, 'last_activity' => time()]);

        $this->assertSame(3, $repository->deleteExpired(time() - 7200));
        $this->assertNull($repository->find('a'));
        $this->assertNotNull($repository->find('fresh'));
        $this->assertSame(0, $repository->deleteExpired(time() - 7200));
    }
}
