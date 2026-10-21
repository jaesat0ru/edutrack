<?php

namespace Tests\Unit;

use App\Repositories\CourseClassRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\CourseClassRepositoryContract;
use Tests\Support\InMemoryCourseClassRepository;

class InMemoryCourseClassRepositoryTest extends TestCase
{
    use CourseClassRepositoryContract;

    private ?InMemoryCourseClassRepository $repository = null;

    protected function repository(): CourseClassRepository
    {
        return $this->repository ??= new InMemoryCourseClassRepository;
    }
}
