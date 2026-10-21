<?php

namespace Tests\Feature;

use App\Repositories\FirestoreWorkgroupRepository;
use App\Repositories\WorkgroupRepository;
use Tests\Support\WorkgroupRepositoryContract;

class FirestoreEmulatorWorkgroupRepositoryTest extends FirestoreEmulatorRepositoryTestCase
{
    use WorkgroupRepositoryContract;

    protected function repository(): WorkgroupRepository
    {
        return new FirestoreWorkgroupRepository($this->firestore, $this->ids);
    }
}
