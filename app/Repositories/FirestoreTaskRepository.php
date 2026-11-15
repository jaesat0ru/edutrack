<?php

namespace App\Repositories;

use Google\Cloud\Firestore\CollectionReference;
use Kreait\Firebase\Contract\Firestore;

class FirestoreTaskRepository implements TaskRepository
{
    use CachesFirestoreReads;

    public function __construct(
        private readonly Firestore $firestore,
    ) {}

    public function create(array $attributes): array
    {
        $this->forgetReads('t');
        $document = $this->collection()->newDocument();
        $task = $this->normalise($attributes) + ['created_at' => now()->utc()->format('Y-m-d\TH:i:s.u\Z')];
        $task['id'] = $document->id();
        $document->set($task);

        return $task;
    }

    public function find(string $id): ?array
    {
        return $this->remember('t', 'find:'.$id, function () use ($id): ?array {
            $snapshot = $this->collection()->document($id)->snapshot();

            return $snapshot->exists() ? $snapshot->data() + ['id' => $snapshot->id()] : null;
        });
    }

    public function update(string $id, array $attributes): ?array
    {
        $current = $this->find($id);
        if ($current === null) {
            return null;
        }

        $task = array_merge($current, $this->normalise($attributes), ['id' => $id]);
        $this->forgetReads('t');
        $this->collection()->document($id)->set($task);

        return $task;
    }

    public function delete(string $id): void
    {
        $this->forgetReads('t');
        $this->collection()->document($id)->delete();
    }

    public function forWorkgroup(int|string $workgroupId): array
    {
        return $this->query('workgroup_id', (string) $workgroupId);
    }

    public function assignedTo(int|string $userId): array
    {
        return $this->query('assigned_to', (string) $userId);
    }

    public function all(): array
    {
        return $this->query();
    }

    private function query(?string $field = null, ?string $value = null): array
    {
        $everything = $field === null ? null : $this->peekRead('t', 'query:'.serialize([null, null]));

        // A second separate lookup means a loop of lookups: read the collection once instead.
        if ($field !== null && $everything === null && $this->countReads('t', 'query:') >= 1) {
            $everything = $this->query();
        }

        if (is_array($everything)) {
            return array_values(array_filter($everything, fn (array $task): bool => (string) ($task[$field] ?? '') === $value));
        }

        return $this->remember('t', 'query:'.serialize([$field, $value]), fn (): array => $this->runQuery($field, $value));
    }

    private function runQuery(?string $field, ?string $value): array
    {
        $tasks = [];
        $source = $field === null ? $this->collection() : $this->collection()->where($field, '=', $value);
        foreach ($source->documents() as $snapshot) {
            $tasks[] = $snapshot->data() + ['id' => $snapshot->id()];
        }

        // Sorted in PHP so no composite Firestore index is required.
        usort($tasks, fn (array $a, array $b): int => strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? '')));

        return $tasks;
    }

    private function collection(): CollectionReference
    {
        return $this->firestore->database()->collection('workgroup_tasks');
    }

    /** Foreign keys are stored as strings so they match the existing Firestore task documents. */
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
