<?php

namespace App\Repositories;

use App\Services\FirestoreNumericIdGenerator;
use Google\Cloud\Firestore\CollectionReference;
use Kreait\Firebase\Contract\Firestore;

abstract class FirestoreNumericDocumentRepository
{
    use CachesFirestoreReads;

    public function __construct(
        private readonly Firestore $firestore,
        private readonly FirestoreNumericIdGenerator $ids,
    ) {}

    protected function createRecord(array $attributes): array
    {
        $timestamp = now()->utc()->format('Y-m-d\TH:i:s.u\Z');
        $record = $this->normalise($attributes) + [
            'id' => $this->ids->next($this->collectionName()),
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];

        $this->forgetReads($this->collectionName());
        $this->collection()->document($this->documentId($record['id']))->set($record);

        return $record;
    }

    protected function findRecord(int|string $id): ?array
    {
        $everything = $this->peekRead($this->collectionName(), 'query:'.serialize([null, '=', null]));

        if (is_array($everything)) {
            foreach ($everything as $record) {
                if ((int) $record['id'] === (int) $id) {
                    return $record;
                }
            }

            return null;
        }

        // A second separate find means a loop of lookups: read the collection once instead.
        if ($this->countReads($this->collectionName(), 'find:') >= 1) {
            return collect($this->query())->first(fn (array $record): bool => (int) $record['id'] === (int) $id);
        }

        return $this->remember($this->collectionName(), 'find:'.$this->documentId($id), function () use ($id): ?array {
            $snapshot = $this->collection()->document($this->documentId($id))->snapshot();

            return $snapshot->exists() ? $snapshot->data() + ['id' => (int) $snapshot->id()] : null;
        });
    }

    protected function updateRecord(int|string $id, array $attributes): ?array
    {
        $current = $this->findRecord($id);
        if ($current === null) {
            return null;
        }

        $record = array_merge($current, $this->normalise($attributes), [
            'id' => (int) $id,
            'updated_at' => now()->utc()->format('Y-m-d\TH:i:s.u\Z'),
        ]);

        $this->forgetReads($this->collectionName());
        $this->collection()->document($this->documentId($id))->set($record);

        return $record;
    }

    protected function deleteRecord(int|string $id): void
    {
        $this->forgetReads($this->collectionName());
        $this->collection()->document($this->documentId($id))->delete();
    }

    /** @return list<array> */
    protected function allRecords(): array
    {
        return $this->query();
    }

    /** @return list<array> */
    protected function recordsWhere(?string $field = null, mixed $value = null, string $operator = '='): array
    {
        return $this->query($field, $value, $operator);
    }

    abstract protected function collectionName(): string;

    protected function normalise(array $attributes): array
    {
        return $attributes;
    }

    private function collection(): CollectionReference
    {
        return $this->firestore->database()->collection($this->collectionName());
    }

    private function documentId(int|string $id): string
    {
        return (string) (int) $id;
    }

    /** @return list<array> */
    private function query(?string $field = null, mixed $value = null, string $operator = '='): array
    {
        // After one full read of the collection, field lookups are answered from memory.
        // A second separate field lookup means a loop of lookups, so read the collection once.
        $supported = $field !== null && in_array($operator, ['=', 'array-contains'], true);
        $everything = $field === null ? null : $this->peekRead($this->collectionName(), 'query:'.serialize([null, '=', null]));

        if ($supported && $everything === null && $this->countReads($this->collectionName(), 'query:') >= 1) {
            $everything = $this->query();
        }

        if (is_array($everything) && $supported) {
            return array_values(array_filter($everything, fn (array $record): bool => $operator === '='
                ? ($record[$field] ?? null) === $value
                : is_array($record[$field] ?? null) && in_array($value, $record[$field], true)));
        }

        return $this->remember(
            $this->collectionName(),
            'query:'.serialize([$field, $operator, $value]),
            fn (): array => $this->runQuery($field, $value, $operator),
        );
    }

    /** @return list<array> */
    private function runQuery(?string $field, mixed $value, string $operator): array
    {
        $records = [];
        $source = $field === null
            ? $this->collection()
            : $this->collection()->where($field, $operator, $value);

        foreach ($source->documents() as $snapshot) {
            $records[] = $snapshot->data() + ['id' => (int) $snapshot->id()];
        }

        usort($records, fn (array $a, array $b): int => strcmp((string) ($a['created_at'] ?? ''), (string) ($b['created_at'] ?? '')));

        return $records;
    }
}
