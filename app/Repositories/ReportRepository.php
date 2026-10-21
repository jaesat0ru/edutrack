<?php

namespace App\Repositories;

interface ReportRepository
{
    public function create(array $attributes): array;

    public function find(int|string $id): ?array;

    public function update(int|string $id, array $attributes): ?array;

    public function delete(int|string $id): void;

    /** @return list<array> */
    public function all(): array;

    /** @return list<array> */
    public function forWorkgroup(int|string $workgroupId): array;

    /** @return list<array> */
    public function forGenerator(int|string $userId): array;
}
