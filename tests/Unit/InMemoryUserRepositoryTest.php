<?php

namespace Tests\Unit;

use App\Repositories\UserRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemoryUserRepository;
use Tests\Support\UserRepositoryContract;

class InMemoryUserRepositoryTest extends TestCase
{
    use UserRepositoryContract;

    private ?InMemoryUserRepository $repository = null;

    protected function repository(): UserRepository
    {
        return $this->repository ??= new InMemoryUserRepository;
    }
}
