<?php

namespace App\Services;

use Illuminate\Support\Collection;

class AcademicRiskService
{
    public const ON_TRACK = 'on_track';

    public const NEEDS_ATTENTION = 'needs_attention';

    public const AT_RISK = 'at_risk';

    private const LABELS = [
        self::ON_TRACK => 'On Track',
        self::NEEDS_ATTENTION => 'Needs Attention',
        self::AT_RISK => 'At Risk',
    ];

    /**
     * Three levels with the reasons behind them:
     * - At Risk: CGPA dropped by 0.20 or more, 2+ overdue tasks, or contribution
     *   below half of a fair share of the group.
     * - Needs Attention: CGPA dropped by 0.10 or more, 1 overdue task, or
     *   contribution below 80% of a fair share.
     * Contribution is only judged when it is given, so a group with no approved
     * work yet does not mark everyone at risk.
     */
    public function assess(Collection $assignedTasks, Collection $cgpaRecords, ?float $contributionPercentage = null, ?int $groupSize = null): array
    {
        $overdueCount = $assignedTasks->filter(fn ($task): bool => $task->status !== 'completed'
            && $task->due_date !== null
            && $task->due_date->isPast())->count();
        // Semester order when the student recorded it; date order for older records.
        $records = $cgpaRecords
            ->sortBy(fn ($record): string => sprintf('%02d|%s', $record->semester ?? 0, $record->recorded_at?->format('Y-m-d')))
            ->values();
        $cgpaDrop = $records->count() >= 2
            ? round((float) $records->last()->cgpa - (float) $records[$records->count() - 2]->cgpa, 2)
            : 0.0;
        $reasons = [];
        $warnings = [];

        if ($cgpaDrop <= -0.20) {
            $reasons[] = 'CGPA dropped by at least 0.20 points';
        } elseif ($cgpaDrop <= -0.10) {
            $warnings[] = 'CGPA dropped by '.number_format(abs($cgpaDrop), 2).' points';
        }

        if ($overdueCount >= 2) {
            $reasons[] = "{$overdueCount} overdue tasks";
        } elseif ($overdueCount === 1) {
            $warnings[] = '1 overdue task';
        }

        if ($contributionPercentage !== null && $assignedTasks->isNotEmpty()) {
            // Without a group size, keep the original 25% line.
            $fairShare = $groupSize > 0 ? 100 / $groupSize : null;
            $riskLine = $fairShare !== null ? $fairShare / 2 : 25;

            // Say it plainly: "only 5% (fair share is 25%)" is clearer than a computed threshold.
            $message = $fairShare !== null
                ? 'contribution is only '.round($contributionPercentage).'% (fair share is '.round($fairShare).'%)'
                : 'contribution is below 25%';

            if ($contributionPercentage < $riskLine) {
                $reasons[] = $message;
            } elseif ($fairShare !== null && $contributionPercentage < $fairShare * 0.8) {
                $warnings[] = $message;
            }
        }

        $level = match (true) {
            $reasons !== [] => self::AT_RISK,
            $warnings !== [] => self::NEEDS_ATTENTION,
            default => self::ON_TRACK,
        };

        return [
            'at_risk' => $level === self::AT_RISK,
            'level' => $level,
            'status' => self::LABELS[$level],
            'reasons' => $reasons,
            'warnings' => $warnings,
            'cgpa_change' => $cgpaDrop,
            'overdue_task_count' => $overdueCount,
            'contribution_percentage' => round($contributionPercentage ?? 0, 2),
        ];
    }

    /** The more serious of two levels. */
    public static function worst(string $a, string $b): string
    {
        $order = [self::ON_TRACK => 0, self::NEEDS_ATTENTION => 1, self::AT_RISK => 2];

        return $order[$a] >= $order[$b] ? $a : $b;
    }

    public static function label(string $level): string
    {
        return self::LABELS[$level] ?? self::LABELS[self::ON_TRACK];
    }
}
