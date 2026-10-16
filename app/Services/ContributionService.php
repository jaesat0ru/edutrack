<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Support\Collection;

class ContributionService
{
    private const COMPLETION_WEIGHT = 0.5;

    private const ACTIVITY_WEIGHT = 0.5;

    /**
     * Completion only counts toward contribution when the task does not need proof
     * (older tasks) or when its proof has been approved by the team leader.
     */
    private const COUNTED_COMPLETION = "CASE WHEN tasks.requires_proof = 0 OR EXISTS (SELECT 1 FROM task_submissions WHERE task_submissions.task_id = tasks.id AND task_submissions.status = 'approved') THEN tasks.completion_percentage ELSE 0 END";

    public function recalculateForTask(Task $task): void
    {
        $tasks = $task->workgroup->tasks()->get();
        $totalHours = (float) $tasks->sum(fn (Task $workgroupTask): float => (float) ($workgroupTask->actual_hours ?? 0));

        foreach ($tasks as $workgroupTask) {
            $score = $totalHours > 0
                ? ((float) ($workgroupTask->actual_hours ?? 0) / $totalHours) * 100
                : 0;

            $workgroupTask->updateQuietly(['contribution_score' => round($score, 2)]);
        }

        $averageCompletion = (int) round($tasks->avg('completion_percentage') ?? 0);

        $task->workgroup->progressTrends()->updateOrCreate(
            ['recorded_at' => today()],
            ['completion_percentage' => $averageCompletion]
        );
    }

    /**
     * Calculate member contribution from normalized task completion and
     * member-recorded task updates. If one source has no data, the available
     * source supplies the full percentage until both sources are populated.
     *
     * @param  Collection<int, User>  $members
     * @return Collection<int, array{id: int, name: string, contribution: float, task_completion: float, activity_count: int, status: string}>
     */
    public function memberRowsFor(Workgroup $workgroup, Collection $members): Collection
    {
        $memberIds = $members->modelKeys();

        if ($memberIds === []) {
            return collect();
        }

        $taskStats = Task::query()
            ->where('workgroup_id', $workgroup->id)
            ->whereIn('assigned_to', $memberIds)
            ->selectRaw(
                'assigned_to, SUM('.self::COUNTED_COMPLETION.') AS completion_points, AVG('.self::COUNTED_COMPLETION.') AS average_completion'
            )
            ->groupBy('assigned_to')
            ->get()
            ->keyBy('assigned_to');

        $activityStats = TaskActivityLog::query()
            ->join('tasks', 'tasks.id', '=', 'task_activity_logs.task_id')
            ->where('tasks.workgroup_id', $workgroup->id)
            ->whereIn('task_activity_logs.user_id', $memberIds)
            ->selectRaw('task_activity_logs.user_id, COUNT(*) AS activity_count, MAX(task_activity_logs.created_at) AS latest_activity_at')
            ->groupBy('task_activity_logs.user_id')
            ->get()
            ->keyBy('user_id');

        $totalCompletionPoints = (float) $taskStats->sum('completion_points');
        $totalActivityCount = (int) $activityStats->sum('activity_count');

        return $members->map(function (User $member) use ($taskStats, $activityStats, $totalCompletionPoints, $totalActivityCount): array {
            $taskStat = $taskStats->get($member->id);
            $activityStat = $activityStats->get($member->id);
            $completionPoints = (float) ($taskStat?->completion_points ?? 0);
            $activityCount = (int) ($activityStat?->activity_count ?? 0);
            $hasCompletionData = $totalCompletionPoints > 0;
            $hasActivityData = $totalActivityCount > 0;

            $taskShare = $hasCompletionData ? $completionPoints / $totalCompletionPoints : 0;
            $activityShare = $hasActivityData ? $activityCount / $totalActivityCount : 0;
            $contribution = match (true) {
                $hasCompletionData && $hasActivityData => (
                    $taskShare * self::COMPLETION_WEIGHT
                    + $activityShare * self::ACTIVITY_WEIGHT
                ) * 100,
                $hasCompletionData => $taskShare * 100,
                $hasActivityData => $activityShare * 100,
                default => 0,
            };
            $latestActivityAt = $activityStat?->latest_activity_at;
            $isRecentlyActive = $latestActivityAt !== null
                && \Illuminate\Support\Carbon::parse($latestActivityAt)->gte(now()->subDays(14));

            return [
                'id' => $member->id,
                'name' => $member->name,
                'contribution' => round($contribution, 2),
                'task_completion' => round((float) ($taskStat?->average_completion ?? 0), 2),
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
            ->with(['subject', 'members', 'tasks.assignee'])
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
}