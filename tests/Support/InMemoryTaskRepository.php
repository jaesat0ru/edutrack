<?php

namespace Tests\Support;

use App\Repositories\TaskRepository;

class InMemoryTaskRepository implements TaskRepository
{
    /** @var array<string, array> */
    private array $tasks = [];

    private int $sequence = 0;

    public function create(array $attributes): array
    {
        $id = 'task-'.(++$this->sequence);
        $task = $this->normalise($attributes) + ['created_at' => MonotonicClock::next()];
        $task['id'] = $id;

        return $this->tasks[$id] = $task;
    }

    public function find(string $id): ?array
    {
        return $this->tasks[$id] ?? null;
    }

    public function update(string $id, array $attributes): ?array
    {
        if (! isset($this->tasks[$id])) {
            return null;
        }

        return $this->tasks[$id] = array_merge($this->tasks[$id], $this->normalise($attributes), ['id' => $id]);
    }

    /** Test helper: every stored task. */
    public function records(): array
    {
        return array_values($this->tasks);
    }

    public function delete(string $id): void
    {
        unset($this->tasks[$id]);
    }

    public function forWorkgroup(int|string $workgroupId): array
    {
        return $this->where('workgroup_id', (string) $workgroupId);
    }

    public function assignedTo(int|string $userId): array
    {
        return $this->where('assigned_to', (string) $userId);
    }

    public function all(): array
    {
        return $this->where();
    }

    private function where(?string $field = null, ?string $value = null): array
    {
        $matches = array_filter($this->tasks, fn (array $task): bool => $field === null || ($task[$field] ?? null) === $value);
        usort($matches, fn (array $a, array $b): int => strcmp($a['created_at'], $b['created_at']));

        return array_values($matches);
    }

    private function normalise(array $attributes): array
    {
        foreach (['workgroup_id', 'assigned_to'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] !== null) {
                $attributes[$key] = (string) $attributes[$key];
            }
        }

        return $attributes;
    }
}
