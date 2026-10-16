<?php

namespace App\Services;

use Illuminate\Support\Collection;

class AcademicRiskService
{
    public function assess(Collection $assignedTasks, Collection $cgpaRecords, ?float $contributionPercentage = null): array
    {
        // Flag risk for a CGPA drop of at least 0.20, two overdue tasks, or contribution below 25%.
        $overdueCount = $assignedTasks->filter(fn ($task): bool => $task->status !== 'completed'
            && $task->due_date !== null
            && $task->due_date->isPast())->count();
        $contribution = round($contributionPercentage ?? (float) $assignedTasks->sum('contribution_score'), 2);
        $records = $cgpaRecords->sortBy('recorded_at')->values();
        $cgpaDrop = $records->count() >= 2
            ? round((float) $records->last()->cgpa - (float) $records[$records->count() - 2]->cgpa, 2)
            : 0.0;
        $reasons = [];

        if ($cgpaDrop <= -0.20) {
            $reasons[] = 'CGPA dropped by at least 0.20 points';
        }

        if ($overdueCount >= 2) {
            $reasons[] = "{$overdueCount} overdue tasks";
        }

        if ($assignedTasks->isNotEmpty() && $contribution < 25) {
            $reasons[] = 'contribution is below 25%';
        }

        return [
            'at_risk' => $reasons !== [],
            'status' => $reasons === [] ? 'On Track' : 'At Risk',
            'reasons' => $reasons,
            'cgpa_change' => $cgpaDrop,
            'overdue_task_count' => $overdueCount,
            'contribution_percentage' => $contribution,
        ];
    }
}
