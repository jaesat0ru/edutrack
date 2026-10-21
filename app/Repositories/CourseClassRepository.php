<?php

namespace App\Repositories;

interface CourseClassRepository
{
    public function create(array $attributes): array;

    public function find(int|string $id): ?array;

    public function update(int|string $id, array $attributes): ?array;

    public function delete(int|string $id): void;

    /** @return list<array> */
    public function all(): array;

    /** @return list<array> */
    public function forSubject(int|string $subjectId): array;

    /** @return list<array> */
    public function forLecturer(int|string $lecturerId): array;

    /** @return list<array> */
    public function forStudent(int|string $studentId): array;
}
