<?php

namespace App\Repositories;

use Google\Cloud\Firestore\CollectionReference;
use Kreait\Firebase\Contract\Firestore;

class FirestoreTaskChildRepository implements TaskChildRepository
{
    use CachesFirestoreReads;

    public function __construct(
        private readonly Firestore $firestore,
    ) {}

    public function create(string $collection, array $attributes): array
    {
        $this->forgetReads($collection);
        $document = $this->collection($collection)->newDocument();
        $record = $this->normalise($attributes) + ['created_at' => now()->utc()->format('Y-m-d\TH:i:s.u\Z')];
        $record['id'] = $document->id();
        $document->set($record);

        return $record;
    }

    public function find(string $collection, string $id): ?array
    {
        return $this->remember($collection, 'find:'.$id, function () use ($collection, $id): ?array {
            $snapshot = $this->collection($collection)->document($id)->snapshot();

            return $snapshot->exists() ? $snapshot->data() + ['id' => $snapshot->id()] : null;
        });
    }

    public function update(string $collection, string $id, array $attributes): ?array
    {
        $current = $this->find($collection, $id);
        if ($current === null) {
            return null;
        }

        $record = array_merge($current, $this->normalise($attributes), ['id' => $id]);
        $this->forgetReads($collection);
        $this->collection($collection)->document($id)->set($record);

        return $record;
    }

    public function delete(string $collection, string $id): void
    {
        $this->forgetReads($collection);
        $this->collection($collection)->document($id)->delete();
    }

    public function forTask(string $collection, int|string $taskId): array
    {
        $everything = $this->peekRead($collection, 'all');

        // A second separate task lookup means a loop of lookups: read the collection once instead.
        if ($everything === null && $this->countReads($collection, 'task:') >= 1) {
            $everything = $this->all($collection);
        }

        if (is_array($everything)) {
            $records = array_values(array_filter($everything, fn (array $r): bool => (string) ($r['task_id'] ?? '') === (string) $taskId));
            usort($records, fn (array $a, array $b): int => strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? '')));

            return $records;
        }

        return $this->remember($collection, 'task:'.$taskId, fn (): array => $this->loadForTask($collection, $taskId));
    }

    public function all(string $collection): array
    {
        return $this->remember($collection, 'all', function () use ($collection): array {
            $records = [];
            foreach ($this->collection($collection)->documents() as $snapshot) {
                $records[] = $snapshot->data() + ['id' => $snapshot->id()];
            }

            return $records;
        });
    }

    private function loadForTask(string $collection, int|string $taskId): array
    {
        $records = [];
        foreach ($this->collection($collection)->where('task_id', '=', (string) $taskId)->documents() as $snapshot) {
            $records[] = $snapshot->data() + ['id' => $snapshot->id()];
        }

        // Sorted in PHP so no composite Firestore index is required.
        usort($records, fn (array $a, array $b): int => strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? '')));

        return $records;
    }

    private function collection(string $name): CollectionReference
    {
        return $this->firestore->database()->collection($name);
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
