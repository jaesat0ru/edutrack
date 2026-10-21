<?php

namespace Tests\Support;

use App\Repositories\UserRepository;

trait UserRepositoryContract
{
    abstract protected function repository(): UserRepository;

    public function test_user_repository_creates_users_with_numeric_ids_and_normalised_email(): void
    {
        $user = $this->repository()->create([
            'name' => 'Ada',
            'email' => ' ADA@example.test ',
            'role' => 'lecturer',
            'notify_email' => 1,
        ]);

        $this->assertIsInt($user['id']);
        $this->assertSame('ada@example.test', $user['email']);
        $this->assertTrue($user['notify_email']);
        $this->assertSame('ada@example.test', $this->repository()->findByEmail('ada@example.test')['email']);
    }

    public function test_user_repository_finds_many_in_requested_order(): void
    {
        $first = $this->repository()->create(['name' => 'One', 'email' => 'one@example.test', 'role' => 'team_member']);
        $second = $this->repository()->create(['name' => 'Two', 'email' => 'two@example.test', 'role' => 'lecturer']);

        $found = $this->repository()->findMany([$second['id'], $first['id'], 99999]);

        $this->assertSame([$second['id'], $first['id']], array_column($found, 'id'));
    }

    public function test_user_repository_updates_and_deletes_users(): void
    {
        $user = $this->repository()->create(['name' => 'Old', 'email' => 'old@example.test', 'role' => 'team_member']);

        $updated = $this->repository()->update($user['id'], ['role' => 'admin', 'cgpa_goal' => '3.50']);

        $this->assertSame('admin', $updated['role']);
        $this->assertSame(3.5, $updated['cgpa_goal']);
        $this->assertNull($this->repository()->update(99999, ['role' => 'x']));

        $this->repository()->delete($user['id']);

        $this->assertNull($this->repository()->find($user['id']));
        $this->assertNull($this->repository()->findByEmail('old@example.test'));
    }

    public function test_user_repository_filters_by_role(): void
    {
        $this->repository()->create(['name' => 'Admin', 'email' => 'a@example.test', 'role' => 'admin']);
        $this->repository()->create(['name' => 'Lecturer', 'email' => 'l@example.test', 'role' => 'lecturer']);
        $this->repository()->create(['name' => 'Student', 'email' => 's@example.test', 'role' => 'team_member']);

        $this->assertSame(['l@example.test'], array_column($this->repository()->byRole('lecturer'), 'email'));
        $this->assertSame([], $this->repository()->byRole('team_leader'));
    }
}
