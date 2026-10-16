<?php

namespace App\Policies;

use App\Models\Subject;
use App\Models\User;

class SubjectPolicy
{
    /** A lecturer can open a subject when they teach a class or a workgroup in it. */
    public function view(User $user, Subject $subject): bool
    {
        return $user->role === 'lecturer'
            && ($subject->workgroups()->where('lecturer_id', $user->id)->exists()
                || $subject->courseClasses()->where('lecturer_id', $user->id)->exists());
    }
}
