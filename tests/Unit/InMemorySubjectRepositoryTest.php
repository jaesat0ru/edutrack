<?php

namespace Tests\Unit;

use App\Repositories\SubjectRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemorySubjectRepository;
use Tests\Support\SubjectRepositoryContract;

class InMemorySubjectRepositoryTest extends TestCase
{
    use SubjectRepositoryContract;

    private ?InMemorySubjectRepository $repository = null;

    protected function repository(): SubjectRepository
    {
        return $this->repository ??= new InMemorySubjectRepository;
    }
}
