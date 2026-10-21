<?php

namespace Tests\Support;

use App\Repositories\TaskChildRepository;

class InMemoryTaskChildRepository implements TaskChildRepository
{
    /** @var array<string, array<string, array>> */
    private array $records = [];

    private int $sequence = 0;

    public function create(string $collection, array $attributes): array
    {
        $id = $collection.'-'.(++$this->sequence);
        $record = $this->normalise($attributes) + ['created_at' => MonotonicClock::next()];
        $record['id'] = $id;

        return $this->records[$collection][$id] = $record;
    }

    public function find(string $collection, string $id): ?array
    {
        return $this->records[$collection][$id] ?? null;
    }

    public function update(string $collection, string $id, array $attributes): ?array
    {
        if (! isset($this->records[$collection][$id])) {
            return null;
        }

        return $this->records[$collection][$id] = array_merge($this->records[$collection][$id], $this->normalise($attributes), ['id' => $id]);
    }

    public function delete(string $collection, string $id): void
    {
        unset($this->records[$collection][$id]);
    }

    public function forTask(string $collection, int|string $taskId): array
    {
        $matches = array_filter(
            $this->records[$collection] ?? [],
            fn (array $record): bool => ($record['task_id'] ?? null) === (string) $taskId,
        );
        usort($matches, fn (array $a, array $b): int => strcmp($a['created_at'], $b['created_at']));

        return array_values($matches);
    }

    /** Test helper: every stored record of a collection. */
    public function all(string $collection): array
    {
        return $this->records($collection);
    }

    public function records(string $collection): array
    {
        return array_values($this->records[$collection] ?? []);
    }

    private function normalise(array $attributes): array
    {
        foreach (['task_id', 'user_id', 'reviewed_by'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] !== null) {
                $attributes[$key] = (string) $attributes[$key];
            }
        }

        return $attributes;
    }
}
