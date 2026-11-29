<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Support\Collection;

class ContributionService
{
    /**
     * Each task's share of the group's approved work, and the group's progress.
     * Completion only counts when the task needs no proof (older tasks) or its proof was approved.
     * Hours a student types in are kept for their own record but never scored.
     */
    public function recalculateForTask(Task $task): void
    {
        $tasks = Task::forWorkgroup($task->workgroup_id);
        $approvedTaskIds = TaskSubmission::forTasks($tasks->pluck('id'))
            ->filter(fn (TaskSubmission $submission): bool => $submission->status === TaskSubmission::STATUS_APPROVED)
            ->pluck('task_id')
            ->unique()
            ->all();
        $counted = $tasks->mapWithKeys(fn (Task $workgroupTask): array => [
            $workgroupTask->id => ! $workgroupTask->requires_proof || in_array($workgroupTask->id, $approvedTaskIds, true)
                ? (float) $workgroupTask->completion_percentage
                : 0.0,
        ]);
        $totalCounted = (float) $counted->sum();

        foreach ($tasks as $workgroupTask) {
            $score = $totalCounted > 0 ? ($counted[$workgroupTask->id] / $totalCounted) * 100 : 0;

            $workgroupTask->updateQuietly(['contribution_score' => round($score, 2)]);
        }

        $averageCompletion = (int) round($counted->avg() ?? 0);

        $task->workgroup->progressTrends()->updateOrCreate(
            ['recorded_at' => today()],
            ['completion_percentage' => $averageCompletion]
        );
    }

    /**
     * Calculate member contribution as each member's share of the group's
     * approved task completion. Task updates only decide Active / Inactive.
     *
     * @param  Collection<int, User>  $members
     * @return Collection<int, array{id: int, name: string, profile_photo_path: ?string, contribution: float, task_completion: float, activity_count: int, status: string}>
     */
    public function memberRowsFor(Workgroup $workgroup, Collection $members): Collection
    {
        $memberIds = $members->modelKeys();

        if ($memberIds === []) {
            return collect();
        }

        $tasks = Task::forWorkgroup($workgroup);
        $approvedTaskIds = TaskSubmission::forTasks($tasks->pluck('id'))
            ->filter(fn (TaskSubmission $submission): bool => $submission->status === TaskSubmission::STATUS_APPROVED)
            ->pluck('task_id')
            ->unique()
            ->all();

        // Completion only counts when the task needs no proof (older tasks) or its proof was approved.
        $taskStats = $tasks
            ->filter(fn (Task $task): bool => in_array($task->assigned_to, $memberIds, true))
            ->groupBy('assigned_to')
            ->map(function (Collection $memberTasks) use ($approvedTaskIds): array {
                $counted = $memberTasks->map(fn (Task $task): int => ! $task->requires_proof || in_array($task->id, $approvedTaskIds, true)
                    ? $task->completion_percentage
                    : 0);

                return ['completion_points' => $counted->sum(), 'average_completion' => $counted->avg()];
            });

        $activityStats = TaskActivityLog::forTasks($tasks->pluck('id'))
            ->filter(fn (TaskActivityLog $log): bool => in_array($log->user_id, $memberIds, true))
            ->groupBy('user_id')
            ->map(fn (Collection $logs): array => [
                'activity_count' => $logs->count(),
                'latest_activity_at' => $logs->max(fn (TaskActivityLog $log) => $log->created_at),
            ]);
        $totalCompletionPoints = (float) $taskStats->sum('completion_points');

        return $members->map(function (User $member) use ($taskStats, $activityStats, $totalCompletionPoints): array {
            $taskStat = $taskStats->get($member->id);
            $activityStat = $activityStats->get($member->id);
            $completionPoints = (float) ($taskStat['completion_points'] ?? 0);
            $activityCount = (int) ($activityStat['activity_count'] ?? 0);
            // Only approved work counts. How often someone saves an update shows
            // whether they are active, but it never raises their contribution.
            $contribution = $totalCompletionPoints > 0 ? $completionPoints / $totalCompletionPoints * 100 : 0;
            $latestActivityAt = $activityStat['latest_activity_at'] ?? null;
            $isRecentlyActive = $latestActivityAt !== null
                && \Illuminate\Support\Carbon::parse($latestActivityAt)->gte(now()->subDays(14));

            return [
                'id' => $member->id,
                'name' => $member->name,
                'profile_photo_path' => $member->profile_photo_path,
                'contribution' => round($contribution, 2),
                'task_completion' => round((float) ($taskStat['average_completion'] ?? 0), 2),
                'activity_count' => $activityCount,
                'status' => $isRecentlyActive || $completionPoints > 0 ? 'Active' : 'Inactive',
            ];
        });
    }

    public function forUser(User $user): array
    {
        $workgroupIds = $user->workgroups()
            ->pluck('workgroups.id')
            ->unique()
            ->values();
        $workgroups = Workgroup::query()
            ->whereIn('id', $workgroupIds)
            ->with(['subject', 'members'])
            ->orderBy('name')
            ->get();
        $heatmap = $workgroups->map(function (Workgroup $workgroup): array {
            $members = $workgroup->members
                ->concat($workgroup->tasks->pluck('assignee')->filter())
                ->unique('id')
                ->values();

            return [
                'workgroup_id' => $workgroup->id,
                'workgroup' => $workgroup->name,
                'members' => $this->memberRowsFor($workgroup, $members),
            ];
        });
        $participationTotals = [];

        foreach ($heatmap as $group) {
            foreach ($group['members'] as $member) {
                $participationTotals[$member['id']]['total'] = ($participationTotals[$member['id']]['total'] ?? 0)
                    + $member['contribution'];
                $participationTotals[$member['id']]['groups'] = ($participationTotals[$member['id']]['groups'] ?? 0) + 1;
            }
        }

        $participation = collect($participationTotals)
            ->map(fn (array $totals): float => round($totals['total'] / $totals['groups'], 2));

        return [
            'workgroups' => $workgroups,
            'heatmap' => $heatmap,
            'participation' => $participation,
        ];
    }

    /**
     * Whole-number percentages for display that still add up to 100 (largest remainder),
     * so 33.3 / 33.3 / 33.3 shows as 34 / 33 / 33 instead of 33 / 33 / 33.
     * Values that do not add up to about 100 (e.g. all 0%) are simply rounded.
     *
     * @param  array<int|string, float|int|string>  $values
     * @return array<int|string, int>
     */
    public static function wholePercentages(array $values): array
    {
        $values = array_map(fn ($value): float => (float) $value, $values);

        if (abs(array_sum($values) - 100) > 1) {
            return array_map(fn (float $value): int => (int) round($value), $values);
        }

        $whole = array_map(fn (float $value): int => (int) floor($value), $values);
        $left = 100 - array_sum($whole);
        $remainders = array_map(fn (float $value): float => $value - floor($value), $values);
        arsort($remainders);

        foreach (array_keys($remainders) as $key) {
            if ($left-- <= 0) {
                break;
            }
            $whole[$key]++;
        }

        return $whole;
    }
}