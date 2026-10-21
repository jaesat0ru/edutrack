<?php

namespace Tests\Support;

use App\Repositories\WorkgroupRepository;

trait WorkgroupRepositoryContract
{
    abstract protected function repository(): WorkgroupRepository;

    public function test_workgroup_repository_creates_workgroups_with_normalised_member_ids(): void
    {
        $workgroup = $this->repository()->create([
            'subject_id' => '10',
            'course_class_id' => '4',
            'lecturer_id' => '3',
            'team_leader_id' => '8',
            'member_ids' => [8, '9', 8, 10],
            'name' => 'Alpha',
        ]);

        $this->assertIsInt($workgroup['id']);
        $this->assertSame(10, $workgroup['subject_id']);
        $this->assertSame([8, 9, 10], $workgroup['member_ids']);
    }

    public function test_workgroup_repository_updates_and_deletes_workgroups(): void
    {
        $workgroup = $this->repository()->create(['subject_id' => 1, 'name' => 'Alpha', 'member_ids' => [1, 2]]);

        $updated = $this->repository()->update($workgroup['id'], ['member_ids' => [2, 5, 5], 'team_leader_id' => 5]);

        $this->assertSame([2, 5], $updated['member_ids']);
        $this->assertSame(5, $updated['team_leader_id']);
        $this->assertNull($this->repository()->update(99999, ['name' => 'Missing']));

        $this->repository()->delete($workgroup['id']);

        $this->assertNull($this->repository()->find($workgroup['id']));
    }

    public function test_workgroup_repository_filters_by_subject_class_lecturer_leader_and_member(): void
    {
        $first = $this->repository()->create([
            'subject_id' => 7,
            'course_class_id' => 1,
            'lecturer_id' => 3,
            'team_leader_id' => 8,
            'member_ids' => [8, 9],
            'name' => 'Alpha',
        ]);
        $second = $this->repository()->create([
            'subject_id' => 7,
            'course_class_id' => 2,
            'lecturer_id' => 4,
            'team_leader_id' => 10,
            'member_ids' => [10, 11],
            'name' => 'Beta',
        ]);
        $third = $this->repository()->create([
            'subject_id' => 8,
            'course_class_id' => 1,
            'lecturer_id' => 3,
            'team_leader_id' => 12,
            'member_ids' => [12, 9],
            'name' => 'Gamma',
        ]);

        $this->assertSame([$first['id'], $third['id']], array_column($this->repository()->forCourseClass(1), 'id'));
        $this->assertSame([$second['id']], array_column($this->repository()->forCourseClass(2), 'id'));
        $this->assertSame([$first['id']], array_column($this->repository()->forTeamLeader(8), 'id'));
        $this->assertSame([$first['id'], $third['id']], array_column($this->repository()->forLecturer(3), 'id'));
        $this->assertSame([$first['id'], $third['id']], array_column($this->repository()->forMember(9), 'id'));
        $this->assertSame([$first['id'], $second['id']], array_column($this->repository()->forSubject(7), 'id'));
    }
}
