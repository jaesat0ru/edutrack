<?php

namespace App\Http\Controllers;

use App\Models\ProgressTrend;
use App\Models\Workgroup;
use App\Services\ContributionService;
use App\Services\GroupMonitoringService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function __construct(
        private readonly GroupMonitoringService $monitoring,
        private readonly ContributionService $contributions,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        // The team leader is decided per workgroup, so a student who leads any
        // workgroup also gets the group performance view.
        if ($user->role === 'team_leader' || $user->ledWorkgroups()->exists()) {
            return view('dashboard.team-leader', [
                'workgroups' => $this->monitoring->forTeamLeader($user),
            ]);
        }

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

        $upcomingTasks = $user->assignedTasks()
            ->with('workgroup.subject')
            ->where('status', '!=', 'completed')
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->limit(8)
            ->get();

        return view('dashboard.student', [
            'workgroups' => $workgroups,
            'trends' => $trends,
            'participation' => $participation,
            'cgpaGoal' => $user->cgpa_goal,
            'subjectContribution' => $subjectContribution,
            'projectShares' => $projectShares,
            'projectGroup' => $focus?->name,
            'trendPoints' => $trendPoints,
            'trendGroup' => $trendGroup?->name,
            'upcomingTasks' => $upcomingTasks,
        ]);
    }
}
