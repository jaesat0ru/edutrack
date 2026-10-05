<?php

namespace App\Http\Controllers;

use App\Models\ProgressTrend;
use App\Models\Workgroup;
use App\Services\GroupMonitoringService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function __construct(
        private readonly GroupMonitoringService $monitoring,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->role === 'team_leader') {
            return view('dashboard.team-leader', [
                'workgroups' => $this->monitoring->forTeamLeader($user),
            ]);
        }

        $tasks = $user->assignedTasks()->with('workgroup')->latest()->get();

        $workgroups = $user->workgroups()->with('subject')->get();

        $trends = ProgressTrend::query()
            ->whereIn('workgroup_id', $workgroups->pluck('id'))
            ->orderBy('recorded_at')
            ->get(['workgroup_id', 'recorded_at', 'completion_percentage'])
            ->groupBy('workgroup_id');

        $participation = $workgroups->map(fn (Workgroup $workgroup): array => [
            'workgroup' => $workgroup->name,
            'members' => $workgroup->members()->get(['id', 'name'])->map(fn ($member): array => [
                'name' => $member->name,
                'contribution' => round((float) $workgroup->tasks()->where('assigned_to', $member->id)->sum('contribution_score'), 2),
            ]),
        ]);

        return view('dashboard.student', [
            'tasks' => $tasks,
            'workgroups' => $workgroups,
            'trends' => $trends,
            'participation' => $participation,
            'cgpaGoal' => $user->cgpa_goal,
        ]);
    }
}
