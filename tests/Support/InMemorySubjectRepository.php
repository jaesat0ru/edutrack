<?php

namespace Tests\Support;

use App\Repositories\SubjectRepository;

class InMemorySubjectRepository extends InMemoryNumericDocumentRepository implements SubjectRepository
{
    public function create(array $attributes): array
    {
        return $this->createRecord($attributes);
    }

    public function find(int|string $id): ?array
    {
        return $this->findRecord($id);
    }

    public function findByCode(string $code): ?array
    {
        return $this->recordsWhere('code', trim($code))[0] ?? null;
    }

    public function update(int|string $id, array $attributes): ?array
    {
        return $this->updateRecord($id, $attributes);
    }

    public function delete(int|string $id): void
    {
        $this->deleteRecord($id);
    }

    public function all(): array
    {
        return $this->allRecords();
    }

    public function forLecturer(int|string $lecturerId): array
    {
        return $this->recordsWhere('lecturer_id', (int) $lecturerId);
    }

    protected function normalise(array $attributes): array
    {
        if (array_key_exists('code', $attributes) && $attributes['code'] !== null) {
            $attributes['code'] = trim((string) $attributes['code']);
        }

        foreach (['lecturer_id', 'credits'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] !== null) {
                $attributes[$key] = (int) $attributes[$key];
            }
        }

        return $attributes;
    }
}
