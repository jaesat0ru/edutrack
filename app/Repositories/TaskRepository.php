<?php

namespace App\Repositories;

interface TaskRepository
{
    /** Creates a task and returns it, including its generated string `id`. */
    public function create(array $attributes): array;

    public function find(string $id): ?array;

    /** Merges the attributes into the task and returns it, or null when it does not exist. */
    public function update(string $id, array $attributes): ?array;

    public function delete(string $id): void;

    /** @return list<array> Tasks of one workgroup, ordered by creation. */
    public function forWorkgroup(int|string $workgroupId): array;

    /** @return list<array> Tasks assigned to one user, ordered by creation. */
    public function assignedTo(int|string $userId): array;

    /** @return list<array> Every task, ordered by creation. */
    public function all(): array;
}
