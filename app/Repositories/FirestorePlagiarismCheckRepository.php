<?php

namespace App\Repositories;

use App\Services\FirestoreNumericIdGenerator;
use Kreait\Firebase\Contract\Firestore;

class FirestorePlagiarismCheckRepository extends FirestoreNumericDocumentRepository implements PlagiarismCheckRepository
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

    public function forReport(int|string $reportId): array
    {
        return $this->recordsWhere('report_id', (int) $reportId);
    }

    protected function collectionName(): string
    {
        return 'app_plagiarism_checks';
    }

    protected function normalise(array $attributes): array
    {
        if (array_key_exists('report_id', $attributes) && $attributes['report_id'] !== null) {
            $attributes['report_id'] = (int) $attributes['report_id'];
        }

        if (array_key_exists('similarity_score', $attributes) && $attributes['similarity_score'] !== null) {
            $attributes['similarity_score'] = (float) $attributes['similarity_score'];
        }

        return $attributes;
    }
}
