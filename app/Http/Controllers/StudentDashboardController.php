<?php

namespace App\Http\Controllers;

use App\Models\ProgressTrend;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\AcademicRiskService;
use App\Services\ContributionService;
use App\Services\GroupMonitoringService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function __construct(
        private readonly GroupMonitoringService $monitoring,
        private readonly ContributionService $contributions,
        private readonly AcademicRiskService $risk,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $personal = $this->personalData($user);

        // The team leader is decided per workgroup. A student who leads a group gets
        // Group Performance on top, and keeps their own work (status, trends, tasks).
        if ($user->role === 'team_leader' || $user->ledWorkgroups()->exists()) {
            $ledGroups = $this->monitoring->forTeamLeader($user);
            $ledTrends = ProgressTrend::query()
                ->whereIn('workgroup_id', $ledGroups->pluck('workgroup_id'))
                ->orderBy('recorded_at')
                ->get(['workgroup_id', 'recorded_at', 'completion_percentage'])
                ->groupBy('workgroup_id')
                ->map(fn (Collection $rows): Collection => $rows->map(fn ($trend): array => [
                    'date' => $trend->recorded_at->format('d M'),
                    'value' => (int) $trend->completion_percentage,
                ])->values());

            return view('dashboard.team-leader', $personal + [
                'workgroups' => $ledGroups,
                'ledTrends' => $ledTrends,
            ]);
        }

        return view('dashboard.student', $personal);
    }

    /** The student's own dashboard data: status, contribution, trends and upcoming tasks. */
    private function personalData(User $user): array
    {
        $workgroups = $user->workgroups()->with(['subject', 'members'])->get();

        $trends = ProgressTrend::query()
            ->whereIn('workgroup_id', $workgroups->pluck('id'))
            ->orderBy('recorded_at')
            ->get(['workgroup_id', 'recorded_at', 'completion_percentage'])
            ->groupBy('workgroup_id');

        $rowsByWorkgroup = $workgroups->mapWithKeys(fn (Workgroup $workgroup): array => [
            $workgroup->id => $this->contributions->memberRowsFor($workgroup, $workgroup->members),
        ]);

        $participation = $workgroups->map(fn (Workgroup $workgroup): array => [
            'workgroup' => $workgroup->name,
            'members' => $rowsByWorkgroup[$workgroup->id],
        ]);

        // Contribution of the signed-in student in each subject.
        $subjectContribution = $workgroups->map(function (Workgroup $workgroup) use ($rowsByWorkgroup, $user): array {
            $mine = $rowsByWorkgroup[$workgroup->id]->firstWhere('id', $user->id);

            return [
                'label' => $workgroup->subject?->code ?? $workgroup->name,
                'workgroup' => $workgroup->name,
                'value' => (float) ($mine['contribution'] ?? 0),
            ];
        })->values();

        // Share of every member in the group that is currently active.
        $focus = $workgroups->first(
            fn (Workgroup $workgroup): bool => $rowsByWorkgroup[$workgroup->id]->sum('contribution') > 0
        ) ?? $workgroups->first();

        $projectShares = $focus === null
            ? collect()
            : $rowsByWorkgroup[$focus->id]->map(fn (array $row): array => [
                'name' => $row['id'] === $user->id ? 'You' : $row['name'],
                'value' => (float) $row['contribution'],
            ])->values();

        $trendGroup = $workgroups->first(fn (Workgroup $workgroup): bool => ($trends[$workgroup->id] ?? collect())->isNotEmpty());
        $trendPoints = $trendGroup === null
            ? collect()
            : $trends[$trendGroup->id]->map(fn ($trend): array => [
                'date' => $trend->recorded_at->format('d M'),
                'value' => (int) $trend->completion_percentage,
            ])->values();

        $upcomingTasks = Task::sortByDeadline(
            $user->assignedTasks->filter(fn (Task $task): bool => $task->status !== 'completed')
        )->take(8);

        return [
            'trends' => $trends,
            'participation' => $participation,
            'cgpaGoal' => $user->cgpa_goal,
            'subjectContribution' => $subjectContribution,
            'projectShares' => $projectShares,
            'projectGroup' => $focus?->name,
            'trendPoints' => $trendPoints,
            'trendGroup' => $trendGroup?->name,
            'upcomingTasks' => $upcomingTasks,
            'myStatus' => $this->myStatus($user, $workgroups, $rowsByWorkgroup),
        ];
    }

    /**
     * The student's own status (On Track / Needs Attention / At Risk) with the
     * reasons, so they see a warning early instead of only the lecturer seeing it.
     *
     * @return array{level: string, label: string, items: array<int, array{level: string, text: string}>}
     */
    private function myStatus(User $user, Collection $workgroups, Collection $rowsByWorkgroup): array
    {
        $items = [];
        $level = AcademicRiskService::ON_TRACK;
        $addFrom = function (array $assessment, string $prefix) use (&$items, &$level): void {
            foreach ($assessment['reasons'] as $reason) {
                $items[] = ['level' => AcademicRiskService::AT_RISK, 'text' => $prefix.ucfirst($reason)];
            }
            foreach ($assessment['warnings'] as $warning) {
                $items[] = ['level' => AcademicRiskService::NEEDS_ATTENTION, 'text' => $prefix.ucfirst($warning)];
            }
            $level = AcademicRiskService::worst($level, $assessment['level']);
        };

        // CGPA is about the student overall; tasks and contribution are per group.
        $addFrom($this->risk->assess(collect(), $user->academicRecords()->orderBy('recorded_at')->get()), '');

        $myTasks = $user->assignedTasks;

        foreach ($workgroups as $workgroup) {
            $rows = $rowsByWorkgroup[$workgroup->id];
            $mine = $rows->firstWhere('id', $user->id);

            $addFrom($this->risk->assess(
                $myTasks->where('workgroup_id', $workgroup->id),
                collect(),
                $rows->sum('contribution') > 0 ? (float) ($mine['contribution'] ?? 0) : null,
                $workgroup->members->count(),
            ), ($workgroup->subject?->code ?? $workgroup->name).': ');
        }

        return ['level' => $level, 'label' => AcademicRiskService::label($level), 'items' => $items];
    }
}
