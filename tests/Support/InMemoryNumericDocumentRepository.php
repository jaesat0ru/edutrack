<?php

namespace Tests\Support;

abstract class InMemoryNumericDocumentRepository
{
    /** @var array<int, array> */
    private array $records = [];

    private int $sequence = 0;

    protected function createRecord(array $attributes): array
    {
        $timestamp = MonotonicClock::next();
        $record = $this->normalise($attributes) + [
            'id' => ++$this->sequence,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];

        return $this->records[$record['id']] = $record;
    }

    protected function findRecord(int|string $id): ?array
    {
        return $this->records[(int) $id] ?? null;
    }

    protected function updateRecord(int|string $id, array $attributes): ?array
    {
        $id = (int) $id;
        if (! isset($this->records[$id])) {
            return null;
        }

        return $this->records[$id] = array_merge($this->records[$id], $this->normalise($attributes), [
            'id' => $id,
            'updated_at' => MonotonicClock::next(),
        ]);
    }

    protected function deleteRecord(int|string $id): void
    {
        unset($this->records[(int) $id]);
    }

    /** @return list<array> */
    protected function allRecords(): array
    {
        return $this->where();
    }

    /** @return list<array> */
    protected function recordsWhere(?string $field = null, mixed $value = null, string $operator = '='): array
    {
        return $this->where($field, $value, $operator);
    }

    /** Test helper: every stored record. */
    public function records(): array
    {
        return array_values($this->records);
    }

    protected function normalise(array $attributes): array
    {
        return $attributes;
    }

    /** @return list<array> */
    private function where(?string $field = null, mixed $value = null, string $operator = '='): array
    {
        $matches = array_filter($this->records, function (array $record) use ($field, $value, $operator): bool {
            if ($field === null) {
                return true;
            }

            $current = $record[$field] ?? null;

            return match ($operator) {
                'array-contains' => is_array($current) && in_array($value, $current, true),
                default => $current === $value,
            };
        });

        usort($matches, fn (array $a, array $b): int => strcmp((string) $a['created_at'], (string) $b['created_at']));

        return array_values($matches);
    }
}
