<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Workgroup;

class WorkgroupPolicy
{
    public function view(User $user, Workgroup $workgroup): bool
    {
        return match ($user->role) {
            'lecturer' => $workgroup->lecturer_id === $user->id,
            'team_leader' => $workgroup->team_leader_id === $user->id,
            'team_member' => $workgroup->members()->whereKey($user->id)->exists(),
            default => false,
        };
    }

    public function update(User $user, Workgroup $workgroup): bool
    {
        return match ($user->role) {
            'lecturer' => $workgroup->lecturer_id === $user->id,
            'team_leader' => $workgroup->team_leader_id === $user->id,
            default => false,
        };
    }
}
