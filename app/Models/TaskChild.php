<?php

namespace App\Models;

use App\Repositories\TaskChildRepository;
use Illuminate\Support\Collection;

/** A submission, comment or activity log that belongs to a task. */
abstract class TaskChild extends Document
{
    protected array $casts = [
        'created_at' => 'datetime',
        'user_id' => 'int',
    ];

    protected array $relationMethods = ['task', 'user'];

    abstract protected static function collection(): string;

    protected static function insertRecord(array $attributes): array
    {
        return app(TaskChildRepository::class)->create(static::collection(), $attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(TaskChildRepository::class)->find(static::collection(), $id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(TaskChildRepository::class)->update(static::collection(), $id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(TaskChildRepository::class)->delete(static::collection(), $id);
    }

    /** @return Collection<int, static> Oldest first. */
    public static function forTask(string|int $taskId): Collection
    {
        return collect(app(TaskChildRepository::class)->forTask(static::collection(), $taskId))
            ->map(fn (array $record): static => static::hydrate($record));
    }

    /**
     * @param  iterable<string|int>  $taskIds
     * @return Collection<int, static> Oldest first.
     */
    public static function forTasks(iterable $taskIds): Collection
    {
        return collect($taskIds)
            ->flatMap(fn ($taskId): Collection => static::forTask($taskId))
            ->sortBy(fn (self $record): string => (string) $record->attributes['created_at'])
            ->values();
    }

    public function task(): ?Task
    {
        return Task::find($this->task_id);
    }

    public function user(): ?User
    {
        return $this->user_id === null ? null : User::find($this->user_id);
    }
}
