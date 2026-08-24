<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $this->canManageTask($user, $task);
    }

    public function update(User $user, Task $task): bool
    {
        return $this->canManageTask($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->role === 'team_leader'
            && $task->workgroup?->team_leader_id === $user->id;
    }

    private function canManageTask(User $user, Task $task): bool
    {
        if ($user->role === 'team_member') {
            return $task->assigned_to === $user->id;
        }

        return $user->role === 'team_leader'
            && $task->workgroup?->team_leader_id === $user->id;
    }
}