<?php

namespace Tests\Feature;

use App\Auth\FirestoreResetTokenStore;
use App\Session\FirestoreSessionRepository;

class FirestoreEmulatorSessionHandlerTest extends FirestoreEmulatorRepositoryTestCase
{
    public function test_session_repository_round_trip_and_expiry(): void
    {
        $repo = new FirestoreSessionRepository($this->firestore);
        $id = 'emu-'.uniqid();
        $repo->save($id, ['payload' => 'x', 'user_id' => 1, 'ip_address' => '127.0.0.1', 'user_agent' => 't', 'last_activity' => time()]);

        $this->assertSame('x', $repo->find($id)['payload']);
        $this->assertGreaterThanOrEqual(1, $repo->countActive(time() - 60));
        $this->assertGreaterThanOrEqual(1, $repo->deleteExpired(time() + 60));
        $this->assertNull($repo->find($id));
    }

    public function test_reset_token_store_round_trip(): void
    {
        $store = new FirestoreResetTokenStore($this->firestore);
        $email = 'emu-'.uniqid().'@example.test';
        $store->put($email, ['email' => $email, 'token' => 'h', 'created_at' => date('c')]);

        $this->assertSame('h', $store->find($email)['token']);
        $store->delete($email);
        $this->assertNull($store->find($email));
    }
}
