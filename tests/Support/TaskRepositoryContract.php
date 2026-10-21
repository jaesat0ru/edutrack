<?php

namespace Tests\Support;

use App\Repositories\TaskRepository;

/** Behaviour every TaskRepository implementation must satisfy. */
trait TaskRepositoryContract
{
    abstract protected function repository(): TaskRepository;

    public function test_create_returns_the_task_with_a_string_id_and_string_foreign_keys(): void
    {
        $task = $this->repository()->create(['workgroup_id' => 7, 'assigned_to' => 3, 'title' => 'Draft report', 'status' => 'pending']);

        $this->assertIsString($task['id']);
        $this->assertNotSame('', $task['id']);
        $this->assertSame('7', $task['workgroup_id']);
        $this->assertSame('3', $task['assigned_to']);
        $this->assertSame('Draft report', $this->repository()->find($task['id'])['title']);
    }

    public function test_find_returns_null_for_an_unknown_task(): void
    {
        $this->assertNull($this->repository()->find('does-not-exist'));
    }

    public function test_update_merges_attributes_and_keeps_the_rest(): void
    {
        $task = $this->repository()->create(['workgroup_id' => 1, 'title' => 'Old', 'status' => 'pending']);

        $updated = $this->repository()->update($task['id'], ['status' => 'completed']);

        $this->assertSame('completed', $updated['status']);
        $this->assertSame('Old', $updated['title']);
        $this->assertSame('completed', $this->repository()->find($task['id'])['status']);
        $this->assertNull($this->repository()->update('does-not-exist', ['status' => 'x']));
    }

    public function test_delete_removes_the_task(): void
    {
        $task = $this->repository()->create(['workgroup_id' => 1, 'title' => 'Temp']);

        $this->repository()->delete($task['id']);

        $this->assertNull($this->repository()->find($task['id']));
    }

    public function test_tasks_are_never_returned_for_another_workgroup_or_user(): void
    {
        $first = $this->repository()->create(['workgroup_id' => 1001, 'assigned_to' => 5010, 'title' => 'A']);
        $this->repository()->create(['workgroup_id' => 1002, 'assigned_to' => 5011, 'title' => 'B']);
        $third = $this->repository()->create(['workgroup_id' => 1001, 'assigned_to' => 5010, 'title' => 'C']);

        $this->assertSame([$first['id'], $third['id']], array_column($this->repository()->forWorkgroup(1001), 'id'));
        $this->assertSame(['B'], array_column($this->repository()->forWorkgroup('1002'), 'title'));
        $this->assertSame(['A', 'C'], array_column($this->repository()->assignedTo(5010), 'title'));
        $this->assertSame([], $this->repository()->forWorkgroup(99999));
    }
}
