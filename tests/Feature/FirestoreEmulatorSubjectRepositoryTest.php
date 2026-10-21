<?php

namespace Tests\Feature;

use App\Repositories\FirestoreSubjectRepository;
use App\Repositories\SubjectRepository;
use Tests\Support\SubjectRepositoryContract;

class FirestoreEmulatorSubjectRepositoryTest extends FirestoreEmulatorRepositoryTestCase
{
    use SubjectRepositoryContract;

    protected function repository(): SubjectRepository
    {
        return new FirestoreSubjectRepository($this->firestore, $this->ids);
    }
}
