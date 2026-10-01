<?php

namespace App\Services;

use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Support\Collection;

class HistoryService
{
    private const PREFERENCE_BY_TYPE = [
        'plagiarism' => 'notify_plagiarism',
        'deadline' => 'notify_deadlines',
        'contribution' => 'notify_contribution',
        'academic_risk' => 'notify_academic_risk',
    ];

    public function record(
        User $user,
        string $type,
        string $title,
        ?string $message = null,
        ?Workgroup $workgroup = null,
    ): ?\App\Models\HistoryEvent {
        $preference = self::PREFERENCE_BY_TYPE[$type] ?? null;

        if ($preference !== null && ! $user->{$preference}) {
            return null;
        }

        return $user->historyEvents()->create([
            'workgroup_id' => $workgroup?->id,
            'type' => $type,
            'title' => $title,
            'message' => $message,
        ]);
    }

    public function recordForWorkgroup(
        Workgroup $workgroup,
        string $type,
        string $title,
        ?string $message = null,
    ): Collection {
        $users = collect([$workgroup->lecturer, $workgroup->teamLeader])
            ->filter()
            ->concat($workgroup->members);

        return $users
            ->unique('id')
            ->map(fn (User $user): ?\App\Models\HistoryEvent => $this->record($user, $type, $title, $message, $workgroup));
    }
}
