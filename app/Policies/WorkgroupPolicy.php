<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workgroup;

class WorkgroupPolicy
{
    private const STUDENT_ROLES = ['team_member', 'team_leader'];

    public function view(User $user, Workgroup $workgroup): bool
    {
        if ($this->isStudent($user) && $workgroup->isLedBy($user)) {
            return true;
        }

        return match ($user->role) {
            'lecturer' => (int) $workgroup->lecturer_id === (int) $user->id,
            'team_leader' => $workgroup->team_leader_id === $user->id,
            'team_member' => $workgroup->members()->whereKey($user->id)->exists(),
            default => false,
        };
    }

    public function update(User $user, Workgroup $workgroup): bool
    {
        if ($this->isStudent($user) && $workgroup->isLedBy($user)) {
            return true;
        }

        return match ($user->role) {
            'lecturer' => (int) $workgroup->lecturer_id === (int) $user->id,
            default => false,
        };
    }

    /**
     * Only the team leader of this workgroup may create tasks, review proof and
     * submit the final file.
     */
    public function lead(User $user, Workgroup $workgroup): bool
    {
        return $this->isStudent($user) && $workgroup->isLedBy($user);
    }

    /** Only the workgroup's own lecturer can reopen a submitted final file. */
    public function reopen(User $user, Workgroup $workgroup): bool
    {
        return $user->role === 'lecturer'
            && (int) $workgroup->lecturer_id === (int) $user->id
            && $workgroup->isFinalized();
    }

    private function isStudent(User $user): bool
    {
        return in_array($user->role, self::STUDENT_ROLES, true);
    }
}
