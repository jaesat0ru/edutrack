<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;

class TaskPolicy
{
    private const STUDENT_ROLES = ['team_member', 'team_leader'];

    public function view(User $user, Task $task): bool
    {
        if ($this->isStudent($user)) {
            return $this->isAssignee($user, $task) || $this->leads($user, $task);
        }

        if ($user->role === 'lecturer') {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        // The real check is WorkgroupPolicy::lead (the leader of that workgroup only).
        return $this->isStudent($user);
    }

    public function update(User $user, Task $task): bool
    {
        if ($this->isLocked($task)) {
            return false;
        }

        if ($this->isStudent($user)) {
            return $this->isAssignee($user, $task) || $this->leads($user, $task);
        }

        if ($user->role === 'lecturer') {
            return true;
        }

        return false;
    }

    public function delete(User $user, Task $task): bool
    {
        if ($this->isLocked($task)) {
            return false;
        }

        if ($this->isStudent($user)) {
            return $this->leads($user, $task);
        }

        if ($user->role === 'lecturer') {
            return true;
        }

        return false;
    }

    /** Only the assigned student can upload proof for a task. */
    public function submit(User $user, Task $task): bool
    {
        return $this->isStudent($user)
            && $this->isAssignee($user, $task)
            && ! $this->isLocked($task)
            && ! $task->hasApprovedSubmission();
    }

    /** Only the leader of the workgroup reviews proof. */
    public function review(User $user, Task $task): bool
    {
        return $this->isStudent($user)
            && $this->leads($user, $task)
            && ! $this->isLocked($task);
    }

    /** Who can open proof files: the uploader, the group leader and the lecturer. */
    public function viewSubmissions(User $user, Task $task): bool
    {
        if ($this->isStudent($user)) {
            return $this->isAssignee($user, $task) || $this->leads($user, $task);
        }

        return $user->role === 'lecturer'
            && (int) $task->workgroup?->lecturer_id === (int) $user->id;
    }

    /** The uploader may delete their own proof only while it waits for review. */
    public function deleteSubmission(User $user, Task $task, TaskSubmission $submission): bool
    {
        return $this->isStudent($user)
            && (string) $submission->task_id === (string) $task->id
            && (int) $submission->user_id === (int) $user->id
            && $submission->status === TaskSubmission::STATUS_SUBMITTED
            && ! $this->isLocked($task);
    }

    public function comment(User $user, Task $task): bool
    {
        return $this->viewSubmissions($user, $task);
    }

    /** People can delete only their own comments, on tasks they can still see. */
    public function deleteComment(User $user, Task $task, TaskComment $comment): bool
    {
        return (string) $comment->task_id === (string) $task->id
            && (int) $comment->user_id === (int) $user->id
            && $this->comment($user, $task);
    }

    private function isStudent(User $user): bool
    {
        return in_array($user->role, self::STUDENT_ROLES, true);
    }

    private function isAssignee(User $user, Task $task): bool
    {
        return $task->assigned_to !== null && (int) $task->assigned_to === (int) $user->id;
    }

    private function leads(User $user, Task $task): bool
    {
        return $task->workgroup !== null && $task->workgroup->isLedBy($user);
    }

    private function isLocked(Task $task): bool
    {
        return $task->workgroup?->isFinalized() === true;
    }
}
