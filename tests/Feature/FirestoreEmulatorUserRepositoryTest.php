<?php

namespace Tests\Feature;

use App\Repositories\FirestoreUserRepository;
use App\Repositories\UserRepository;
use Tests\Support\UserRepositoryContract;

class FirestoreEmulatorUserRepositoryTest extends FirestoreEmulatorRepositoryTestCase
{
    use UserRepositoryContract;

    protected function repository(): UserRepository
    {
        return new FirestoreUserRepository($this->firestore, $this->ids);
    }
}
