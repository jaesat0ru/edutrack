<?php

namespace App\Models;

use App\Repositories\TaskRepository;
use Illuminate\Support\Collection;

class Task extends Document
{
    protected array $casts = [
        'workgroup_id' => 'int',
        'assigned_to' => 'int',
        'due_date' => 'datetime',
        'actual_hours' => 'float',
        'completion_percentage' => 'int',
        'contribution_score' => 'float',
        'requires_proof' => 'bool',
        'created_at' => 'datetime',
    ];

    protected array $relationMethods = [
        'workgroup', 'assignee', 'activityLogs', 'submissions', 'latestSubmission', 'comments',
    ];

    protected static function defaults(): array
    {
        return [
            'status' => 'pending',
            'completion_percentage' => 0,
            'contribution_score' => 0,
            'requires_proof' => false,
        ];
    }

    protected static function insertRecord(array $attributes): array
    {
        return app(TaskRepository::class)->create($attributes);
    }

    protected static function findRecord(string $id): ?array
    {
        return app(TaskRepository::class)->find($id);
    }

    protected static function updateRecord(string $id, array $attributes): ?array
    {
        return app(TaskRepository::class)->update($id, $attributes);
    }

    protected static function deleteRecord(string $id): void
    {
        app(TaskRepository::class)->delete($id);
    }

    /** @return Collection<int, static> */
    public static function forWorkgroup(int|string|Workgroup $workgroup): Collection
    {
        $id = $workgroup instanceof Workgroup ? $workgroup->id : $workgroup;

        return static::hydrateMany(app(TaskRepository::class)->forWorkgroup($id));
    }

    /**
     * @param  iterable<int|string>  $workgroupIds
     * @return Collection<int, static>
     */
    public static function forWorkgroups(iterable $workgroupIds): Collection
    {
        return collect($workgroupIds)
            ->unique()
            ->flatMap(fn ($id): Collection => static::forWorkgroup($id))
            ->values();
    }

    /** @return Collection<int, static> */
    public static function assignedTo(int|string|User $user): Collection
    {
        $id = $user instanceof User ? $user->id : $user;

        return static::hydrateMany(app(TaskRepository::class)->assignedTo($id));
    }

    /** @return Collection<int, static> */
    public static function all(): Collection
    {
        return static::hydrateMany(app(TaskRepository::class)->all());
    }

    /** Earliest deadline first; tasks without a deadline go last. */
    public static function sortByDeadline(Collection $tasks): Collection
    {
        return $tasks
            ->sortBy(fn (self $task): string => $task->due_date?->format('Y-m-d H:i:s') ?? '9999-12-31 23:59:59')
            ->values();
    }

    private static function hydrateMany(array $records): Collection
    {
        return collect($records)->map(fn (array $record): static => static::hydrate($record));
    }

    public function workgroup(): ?Workgroup
    {
        return $this->workgroup_id === null ? null : Workgroup::find($this->workgroup_id);
    }

    public function assignee(): ?User
    {
        return $this->assigned_to === null ? null : User::find($this->assigned_to);
    }

    public function activityLogs(): Collection
    {
        return TaskActivityLog::forTask($this->id);
    }

    /** @return Collection<int, TaskSubmission> Newest first. */
    public function submissions(): Collection
    {
        return TaskSubmission::forTask($this->id)->reverse()->values();
    }

    public function latestSubmission(): ?TaskSubmission
    {
        return $this->submissions->first();
    }

    /** @return Collection<int, TaskComment> Oldest first. */
    public function comments(): Collection
    {
        return TaskComment::forTask($this->id);
    }

    public function hasApprovedSubmission(): bool
    {
        return $this->submissions()->contains(fn (TaskSubmission $submission): bool => $submission->status === TaskSubmission::STATUS_APPROVED);
    }
}
