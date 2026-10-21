<?php

namespace App\Repositories;

use App\Services\FirestoreNumericIdGenerator;
use Kreait\Firebase\Contract\Firestore;

class FirestoreCourseClassRepository extends FirestoreNumericDocumentRepository implements CourseClassRepository
{
    public function __construct(
        Firestore $firestore,
        FirestoreNumericIdGenerator $ids,
    ) {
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

    public function forSubject(int|string $subjectId): array
    {
        return $this->recordsWhere('subject_id', (int) $subjectId);
    }

    public function forLecturer(int|string $lecturerId): array
    {
        return $this->recordsWhere('lecturer_id', (int) $lecturerId);
    }

    public function forStudent(int|string $studentId): array
    {
        return $this->recordsWhere('student_ids', (int) $studentId, 'array-contains');
    }

    protected function collectionName(): string
    {
        return 'app_course_classes';
    }

    protected function normalise(array $attributes): array
    {
        foreach (['subject_id', 'lecturer_id'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] !== null) {
                $attributes[$key] = (int) $attributes[$key];
            }
        }

        if (array_key_exists('student_ids', $attributes)) {
            $attributes['student_ids'] = $this->normaliseIds($attributes['student_ids']);
        }

        return $attributes;
    }

    /** @return list<int> */
    private function normaliseIds(mixed $ids): array
    {
        $ids = array_values(array_unique(array_map(
            static fn (mixed $id): int => (int) $id,
            is_array($ids) ? $ids : [],
        )));
        sort($ids);

        return $ids;
    }
}
