<?php

namespace Tests\Support;

use App\Repositories\SubjectRepository;

trait SubjectRepositoryContract
{
    abstract protected function repository(): SubjectRepository;

    public function test_subject_repository_creates_subjects_with_numeric_ids(): void
    {
        $subject = $this->repository()->create([
            'code' => ' WAD201 ',
            'name' => 'Web Development',
            'lecturer_id' => '7',
            'credits' => '3',
        ]);

        $this->assertIsInt($subject['id']);
        $this->assertSame('WAD201', $subject['code']);
        $this->assertSame(7, $subject['lecturer_id']);
        $this->assertSame(3, $subject['credits']);
        $this->assertSame($subject['id'], $this->repository()->findByCode('WAD201')['id']);
    }

    public function test_subject_repository_updates_and_deletes_subjects(): void
    {
        $subject = $this->repository()->create(['code' => 'CS101', 'name' => 'Intro']);

        $updated = $this->repository()->update($subject['id'], ['semester' => 'Year 2 / Sem 1']);

        $this->assertSame('Year 2 / Sem 1', $updated['semester']);
        $this->assertNull($this->repository()->update(99999, ['name' => 'Missing']));

        $this->repository()->delete($subject['id']);

        $this->assertNull($this->repository()->find($subject['id']));
        $this->assertNull($this->repository()->findByCode('CS101'));
    }

    public function test_subject_repository_filters_by_lecturer(): void
    {
        $first = $this->repository()->create(['code' => 'SUB1', 'name' => 'One', 'lecturer_id' => 3]);
        $this->repository()->create(['code' => 'SUB2', 'name' => 'Two', 'lecturer_id' => 4]);
        $third = $this->repository()->create(['code' => 'SUB3', 'name' => 'Three', 'lecturer_id' => 3]);

        $this->assertSame([$first['id'], $third['id']], array_column($this->repository()->forLecturer(3), 'id'));
        $this->assertSame([], $this->repository()->forLecturer(99999));
    }
}
