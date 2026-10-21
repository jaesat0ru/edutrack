<?php

namespace Tests\Unit;

use App\Repositories\WorkgroupRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryWorkgroupRepository;
use Tests\Support\WorkgroupRepositoryContract;

class InMemoryWorkgroupRepositoryTest extends TestCase
{
    use WorkgroupRepositoryContract;

    private ?InMemoryWorkgroupRepository $repository = null;

    protected function repository(): WorkgroupRepository
    {
        return $this->repository ??= new InMemoryWorkgroupRepository;
    }
}
