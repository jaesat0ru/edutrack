<?php

namespace Tests\Support;

use App\Repositories\CourseClassRepository;

trait CourseClassRepositoryContract
{
    abstract protected function repository(): CourseClassRepository;

    public function test_course_class_repository_creates_classes_with_normalised_student_ids(): void
    {
        $class = $this->repository()->create([
            'subject_id' => '2',
            'lecturer_id' => '7',
            'student_ids' => [20, '21', 20],
            'name' => 'SWE 5',
        ]);

        $this->assertIsInt($class['id']);
        $this->assertSame(2, $class['subject_id']);
        $this->assertSame([20, 21], $class['student_ids']);
    }

    public function test_course_class_repository_updates_and_deletes_classes(): void
    {
        $class = $this->repository()->create(['subject_id' => 2, 'name' => 'SWE 5', 'student_ids' => [1]]);

        $updated = $this->repository()->update($class['id'], ['student_ids' => [5, 1, 5], 'lecturer_id' => 3]);

        $this->assertSame([1, 5], $updated['student_ids']);
        $this->assertSame(3, $updated['lecturer_id']);
        $this->assertNull($this->repository()->update(99999, ['name' => 'Missing']));

        $this->repository()->delete($class['id']);

        $this->assertNull($this->repository()->find($class['id']));
    }

    public function test_course_class_repository_filters_by_subject_lecturer_and_student(): void
    {
        $first = $this->repository()->create(['subject_id' => 2, 'lecturer_id' => 7, 'student_ids' => [10, 11], 'name' => 'SWE 5']);
        $second = $this->repository()->create(['subject_id' => 2, 'lecturer_id' => 8, 'student_ids' => [12], 'name' => 'SWE 6']);
        $third = $this->repository()->create(['subject_id' => 3, 'lecturer_id' => 7, 'student_ids' => [11, 13], 'name' => 'MOB 1']);

        $this->assertSame([$first['id'], $second['id']], array_column($this->repository()->forSubject(2), 'id'));
        $this->assertSame([$first['id'], $third['id']], array_column($this->repository()->forLecturer(7), 'id'));
        $this->assertSame([$first['id'], $third['id']], array_column($this->repository()->forStudent(11), 'id'));
        $this->assertSame([], $this->repository()->forStudent(99999));
    }
}
