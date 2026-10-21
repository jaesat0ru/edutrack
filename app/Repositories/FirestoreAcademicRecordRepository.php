<?php

namespace App\Repositories;

use App\Services\FirestoreNumericIdGenerator;
use Kreait\Firebase\Contract\Firestore;

class FirestoreAcademicRecordRepository extends FirestoreNumericDocumentRepository implements AcademicRecordRepository
{
    public function __construct(Firestore $firestore, FirestoreNumericIdGenerator $ids)
    {
        parent::__construct($firestore, $ids);
    }

    public function create(array $attributes): array
    {
        return $this->createRecord($attributes);
    }

    public function find(int|string $id): ?array
    {
        return $this->findRecord($id);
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

    public function forUser(int|string $userId): array
    {
        return $this->recordsWhere('user_id', (int) $userId);
    }

    protected function collectionName(): string
    {
        return 'app_academic_records';
    }

    protected function normalise(array $attributes): array
    {
        if (array_key_exists('user_id', $attributes) && $attributes['user_id'] !== null) {
            $attributes['user_id'] = (int) $attributes['user_id'];
        }

        if (array_key_exists('semester', $attributes) && $attributes['semester'] !== null) {
            $attributes['semester'] = (int) $attributes['semester'];
        }

        if (array_key_exists('cgpa', $attributes) && $attributes['cgpa'] !== null) {
            $attributes['cgpa'] = (float) $attributes['cgpa'];
        }

        return $attributes;
    }
}
