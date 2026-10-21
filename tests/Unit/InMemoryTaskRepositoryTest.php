<?php

namespace Tests\Unit;

use App\Repositories\TaskChildRepository;
use App\Repositories\TaskRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryTaskChildRepository;
use Tests\Support\InMemoryTaskRepository;
use Tests\Support\TaskChildRepositoryContract;
use Tests\Support\TaskRepositoryContract;

class InMemoryTaskRepositoryTest extends TestCase
{
    use TaskRepositoryContract;
    use TaskChildRepositoryContract;

    private ?InMemoryTaskRepository $repository = null;

    private ?InMemoryTaskChildRepository $children = null;

    protected function repository(): TaskRepository
    {
        return $this->repository ??= new InMemoryTaskRepository;
    }

    protected function children(): TaskChildRepository
    {
        return $this->children ??= new InMemoryTaskChildRepository;
    }
}
