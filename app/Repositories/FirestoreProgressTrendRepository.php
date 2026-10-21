<?php

namespace App\Repositories;

use App\Services\FirestoreNumericIdGenerator;
use Kreait\Firebase\Contract\Firestore;

class FirestoreProgressTrendRepository extends FirestoreNumericDocumentRepository implements ProgressTrendRepository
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

    public function forWorkgroup(int|string $workgroupId): array
    {
        return $this->recordsWhere('workgroup_id', (int) $workgroupId);
    }

    protected function collectionName(): string
    {
        return 'app_progress_trends';
    }

    protected function normalise(array $attributes): array
    {
        if (array_key_exists('workgroup_id', $attributes) && $attributes['workgroup_id'] !== null) {
            $attributes['workgroup_id'] = (int) $attributes['workgroup_id'];
        }

        if (array_key_exists('completion_percentage', $attributes) && $attributes['completion_percentage'] !== null) {
            $attributes['completion_percentage'] = (float) $attributes['completion_percentage'];
        }

        return $attributes;
    }
}
