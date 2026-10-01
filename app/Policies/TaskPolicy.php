<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        if ($user->role === 'team_member') {
            return $task->assigned_to === $user->id;
        }

        if ($user->role === 'team_leader') {
            return $task->workgroup?->team_leader_id === $user->id;
        }

        if ($user->role === 'lecturer') {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        // Authorization matrix: only the team leader assigns workgroup tasks.
        return $user->role === 'team_leader';
    }

    public function update(User $user, Task $task): bool
    {
        if ($user->role === 'team_member') {
            return $task->assigned_to === $user->id;
        }

        if ($user->role === 'team_leader') {
            return $task->workgroup?->team_leader_id === $user->id;
        }

        if ($user->role === 'lecturer') {
            return true;
        }

        return false;
    }

    public function delete(User $user, Task $task): bool
    {
        if ($user->role === 'team_leader') {
            return $task->workgroup?->team_leader_id === $user->id;
        }

        if ($user->role === 'lecturer') {
            return true;
        }

        return false;
    }
}