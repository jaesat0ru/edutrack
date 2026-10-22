<?php

namespace Tests\Feature;

use App\Repositories\FirestoreWorkgroupRepository;

/**
 * After a collection is read in full, field lookups and finds must come from memory
 * (this is what keeps the admin dashboard from making one Firestore call per user).
 * Skipped unless FIRESTORE_EMULATOR_HOST is set.
 */
class FirestoreReadCacheTest extends FirestoreEmulatorRepositoryTestCase
{
    public function test_lookups_after_a_full_read_do_not_touch_firestore(): void
    {
        $repository = new FirestoreWorkgroupRepository($this->firestore, $this->ids);
        $a = $repository->create(['name' => 'A', 'lecturer_id' => 7, 'member_ids' => [1, 2]]);
        $b = $repository->create(['name' => 'B', 'lecturer_id' => 8, 'member_ids' => [2, 3]]);

        $this->assertCount(2, $repository->all());

        // Remove the data behind the repository's back: only a cache can still answer.
        $wipe = curl_init('http://'.getenv('FIRESTORE_EMULATOR_HOST').'/emulator/v1/projects/edutrack-test/databases/(default)/documents');
        curl_setopt_array($wipe, [CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        curl_exec($wipe);
        curl_close($wipe);

        $this->assertSame([$a['id']], array_column($repository->forLecturer(7), 'id'));
        $this->assertSame([$a['id'], $b['id']], array_column($repository->forMember(2), 'id'));
        $this->assertSame([$b['id']], array_column($repository->forMember(3), 'id'));
        $this->assertSame([], $repository->forLecturer(99));
        $this->assertSame('B', $repository->find($b['id'])['name']);
        $this->assertNull($repository->find(12345));
    }

    public function test_a_loop_of_finds_and_field_lookups_reads_the_collection_only_once(): void
    {
        $repository = new FirestoreWorkgroupRepository($this->firestore, $this->ids);
        $a = $repository->create(['name' => 'A', 'lecturer_id' => 7, 'member_ids' => [1]]);
        $b = $repository->create(['name' => 'B', 'lecturer_id' => 8, 'member_ids' => [2]]);
        $c = $repository->create(['name' => 'C', 'lecturer_id' => 9, 'member_ids' => [3]]);

        $this->assertSame('A', $repository->find($a['id'])['name']);
        $this->assertSame('B', $repository->find($b['id'])['name']);
        $this->assertSame([$a['id']], array_column($repository->forLecturer(7), 'id'));

        $this->wipeEmulator();

        $this->assertSame('C', $repository->find($c['id'])['name']);
        $this->assertSame([$b['id']], array_column($repository->forLecturer(8), 'id'));
        $this->assertSame([$c['id']], array_column($repository->forMember(3), 'id'));
    }

    public function test_task_children_and_tasks_are_read_once_for_a_loop_of_lookups(): void
    {
        $children = new \App\Repositories\FirestoreTaskChildRepository($this->firestore);
        $tasks = new \App\Repositories\FirestoreTaskRepository($this->firestore);
        $t1 = $tasks->create(['workgroup_id' => 1, 'assigned_to' => 5, 'title' => 'T1']);
        $t2 = $tasks->create(['workgroup_id' => 2, 'assigned_to' => 5, 'title' => 'T2']);
        $t3 = $tasks->create(['workgroup_id' => 3, 'assigned_to' => 6, 'title' => 'T3']);
        foreach ([$t1, $t2, $t3] as $t) {
            $children->create('task_submissions', ['task_id' => $t['id'], 'user_id' => 5, 'status' => 'pending']);
        }

        $this->assertCount(1, $children->forTask('task_submissions', $t1['id']));
        $this->assertCount(1, $children->forTask('task_submissions', $t2['id']));
        $this->assertCount(1, $tasks->forWorkgroup(1));
        $this->assertCount(1, $tasks->forWorkgroup(2));

        $this->wipeEmulator();

        $this->assertCount(1, $children->forTask('task_submissions', $t3['id']));
        $this->assertSame([], $children->forTask('task_submissions', 'nope'));
        $this->assertSame([$t3['id']], array_column($tasks->forWorkgroup(3), 'id'));
        $this->assertSame([$t3['id']], array_column($tasks->assignedTo(6), 'id'));
    }

    private function wipeEmulator(): void
    {
        $wipe = curl_init('http://'.getenv('FIRESTORE_EMULATOR_HOST').'/emulator/v1/projects/edutrack-test/databases/(default)/documents');
        curl_setopt_array($wipe, [CURLOPT_CUSTOMREQUEST => 'DELETE', CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
        curl_exec($wipe);
        curl_close($wipe);
    }

    public function test_a_write_clears_the_cache_so_later_reads_see_it(): void
    {
        $repository = new FirestoreWorkgroupRepository($this->firestore, $this->ids);
        $a = $repository->create(['name' => 'A', 'lecturer_id' => 7, 'member_ids' => [1]]);

        $this->assertCount(1, $repository->all());
        $repository->update($a['id'], ['lecturer_id' => 9]);

        $this->assertSame([], $repository->forLecturer(7));
        $this->assertSame([$a['id']], array_column($repository->forLecturer(9), 'id'));
    }
}
