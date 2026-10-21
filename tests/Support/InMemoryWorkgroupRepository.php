<?php

namespace Tests\Support;

use App\Repositories\WorkgroupRepository;

class InMemoryWorkgroupRepository extends InMemoryNumericDocumentRepository implements WorkgroupRepository
{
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

    public function forCourseClass(int|string $courseClassId): array
    {
        return $this->recordsWhere('course_class_id', (int) $courseClassId);
    }

    public function forLecturer(int|string $lecturerId): array
    {
        return $this->recordsWhere('lecturer_id', (int) $lecturerId);
    }

    public function forTeamLeader(int|string $teamLeaderId): array
    {
        return $this->recordsWhere('team_leader_id', (int) $teamLeaderId);
    }

    public function forMember(int|string $memberId): array
    {
        return $this->recordsWhere('member_ids', (int) $memberId, 'array-contains');
    }

    protected function normalise(array $attributes): array
    {
        foreach (['subject_id', 'course_class_id', 'lecturer_id', 'team_leader_id', 'final_report_id'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] !== null) {
                $attributes[$key] = (int) $attributes[$key];
            }
        }

        if (array_key_exists('member_ids', $attributes)) {
            $attributes['member_ids'] = $this->normaliseIds($attributes['member_ids']);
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
