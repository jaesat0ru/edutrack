<?php

namespace App\Repositories;

interface UserRepository
{
    public function create(array $attributes): array;

    public function find(int|string $id): ?array;

    public function findByEmail(string $email): ?array;

    /** @param list<int|string> $ids @return list<array> */
    public function findMany(array $ids): array;

    public function update(int|string $id, array $attributes): ?array;

    public function delete(int|string $id): void;

    /** @return list<array> */
    public function all(): array;

    /** @return list<array> */
    public function byRole(string $role): array;
}
