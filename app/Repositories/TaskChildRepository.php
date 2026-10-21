<?php

namespace App\Repositories;

/** Stores the records that belong to a task (submissions, comments, activity logs) in named collections. */
interface TaskChildRepository
{
    public const SUBMISSIONS = 'task_submissions';

    public const COMMENTS = 'task_comments';

    public const ACTIVITY_LOGS = 'task_activity_logs';

    public function create(string $collection, array $attributes): array;

    public function find(string $collection, string $id): ?array;

    public function update(string $collection, string $id, array $attributes): ?array;

    public function delete(string $collection, string $id): void;

    /** @return list<array> Records of one task, ordered by creation. */
    public function forTask(string $collection, int|string $taskId): array;

    /** @return list<array> Every record of the collection, whichever task it belongs to. */
    public function all(string $collection): array;
}
