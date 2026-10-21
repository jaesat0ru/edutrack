<?php

namespace Tests\Feature;

use App\Repositories\CourseClassRepository;
use App\Repositories\FirestoreCourseClassRepository;
use Tests\Support\CourseClassRepositoryContract;

class FirestoreEmulatorCourseClassRepositoryTest extends FirestoreEmulatorRepositoryTestCase
{
    use CourseClassRepositoryContract;

    protected function repository(): CourseClassRepository
    {
        return new FirestoreCourseClassRepository($this->firestore, $this->ids);
    }
}
