<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    /**
     * View a task.
     */
    public function view(User $user, Task $task): bool
    {
        // Team members can view tasks assigned to them.
        if ($user->role === 'team_member') {
            return $task->assigned_to === $user->id;
        }

        // Team leaders can view tasks in their workgroup.
        if ($user->role === 'team_leader') {
            return $task->workgroup?->team_leader_id === $user->id;
        }

        // Lecturers can view all tasks.
        if ($user->role === 'lecturer') {
            return true;
        }

        return false;
    }

    /**
     * Create a task.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, [
            'team_leader',
            'lecturer',
        ]);
    }

    /**
     * Update a task.
     */
    public function update(User $user, Task $task): bool
    {
        // Team members can update their assigned tasks.
        if ($user->role === 'team_member') {
            return $task->assigned_to === $user->id;
        }

        // Team leaders can update tasks in their workgroup.
        if ($user->role === 'team_leader') {
            return $task->workgroup?->team_leader_id === $user->id;
        }

        // Lecturers can update all tasks.
        if ($user->role === 'lecturer') {
            return true;
        }

        return false;
    }

    /**
     * Delete a task.
     */
    public function delete(User $user, Task $task): bool
    {
        // Only team leaders can delete tasks in their workgroup.
        if ($user->role === 'team_leader') {
            return $task->workgroup?->team_leader_id === $user->id;
        }

        // Lecturers can delete tasks.
        if ($user->role === 'lecturer') {
            return true;
        }

        return false;
    }
}