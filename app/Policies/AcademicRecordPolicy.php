<?php

namespace App\Policies;

use App\Models\AcademicRecord;
use App\Models\User;

class AcademicRecordPolicy
{
    /** Students record their own semester results in the CGPA Planner. */
    public function create(User $user): bool
    {
        return in_array($user->role, ['team_member', 'team_leader'], true);
    }

    /** A student removes only their own semester results. */
    public function delete(User $user, AcademicRecord $record): bool
    {
        return (int) $record->user_id === (int) $user->id && $record->semester !== null;
    }
}
