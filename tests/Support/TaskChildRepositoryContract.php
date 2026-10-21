<?php

namespace Tests\Support;

use App\Repositories\TaskChildRepository;

/** Behaviour every TaskChildRepository implementation must satisfy. */
trait TaskChildRepositoryContract
{
    abstract protected function children(): TaskChildRepository;

    public function test_records_are_stored_per_collection_and_task_in_creation_order(): void
    {
        $repo = $this->children();
        $first = $repo->create(TaskChildRepository::COMMENTS, ['task_id' => 9001, 'user_id' => 4, 'body' => 'One']);
        $repo->create(TaskChildRepository::COMMENTS, ['task_id' => 9002, 'user_id' => 4, 'body' => 'Other task']);
        $repo->create(TaskChildRepository::SUBMISSIONS, ['task_id' => 9001, 'status' => 'submitted']);
        $third = $repo->create(TaskChildRepository::COMMENTS, ['task_id' => '9001', 'user_id' => 5, 'body' => 'Two']);

        $this->assertSame('9001', $first['task_id']);
        $this->assertSame([$first['id'], $third['id']], array_column($repo->forTask(TaskChildRepository::COMMENTS, 9001), 'id'));
        $this->assertSame(['submitted'], array_column($repo->forTask(TaskChildRepository::SUBMISSIONS, 9001), 'status'));
        $this->assertSame([], $repo->forTask(TaskChildRepository::ACTIVITY_LOGS, 9001));
    }

    public function test_child_update_and_delete(): void
    {
        $repo = $this->children();
        $record = $repo->create(TaskChildRepository::SUBMISSIONS, ['task_id' => 9003, 'status' => 'submitted', 'note' => 'Keep']);

        $updated = $repo->update(TaskChildRepository::SUBMISSIONS, $record['id'], ['status' => 'approved']);

        $this->assertSame('approved', $updated['status']);
        $this->assertSame('Keep', $repo->find(TaskChildRepository::SUBMISSIONS, $record['id'])['note']);
        $this->assertNull($repo->update(TaskChildRepository::SUBMISSIONS, 'missing', ['status' => 'x']));

        $repo->delete(TaskChildRepository::SUBMISSIONS, $record['id']);

        $this->assertNull($repo->find(TaskChildRepository::SUBMISSIONS, $record['id']));
    }
}
