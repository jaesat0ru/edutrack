<?php

namespace App\Repositories;

use App\Services\FirestoreNumericIdGenerator;
use Kreait\Firebase\Contract\Firestore;

class FirestoreHistoryEventRepository extends FirestoreNumericDocumentRepository implements HistoryEventRepository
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

    public function forWorkgroup(int|string $workgroupId): array
    {
        return $this->recordsWhere('workgroup_id', (int) $workgroupId);
    }

    protected function collectionName(): string
    {
        return 'app_history_events';
    }

    protected function normalise(array $attributes): array
    {
        foreach (['user_id', 'workgroup_id'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] !== null) {
                $attributes[$key] = (int) $attributes[$key];
            }
        }

        return $attributes;
    }
}
