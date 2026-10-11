<?php

namespace App\Http\Controllers;

use App\Models\ProgressTrend;
use App\Models\Workgroup;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        // Changed: also load each task's workgroup -> subject (needed for the charts)
        $tasks = $user->assignedTasks()->with('workgroup.subject')->latest()->get();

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

        /*
         * PIE CHART: "Current Project Contribution"
         * All of this student's tasks created THIS YEAR (completed + ongoing),
         * with their completion percentages added up per subject.
         */
        $projectContribution = $tasks
            ->filter(fn ($task) => $task->created_at?->year === now()->year)
            ->groupBy(fn ($task) => $task->workgroup?->subject?->code ?? $task->workgroup?->name ?? 'Other')
            ->map(fn ($group, $code): array => [
                'code' => $code,
                'total' => round((float) $group->sum('completion_percentage'), 2),
            ])
            ->values();

        /*
         * BAR CHART: "Subject Contribution Percentage"
         * Only ONGOING tasks (anything not completed). For each subject:
         * this student's share of the group's completion progress, as a %.
         */
        $subjectContribution = $workgroups
            ->groupBy(fn (Workgroup $workgroup) => $workgroup->subject?->code ?? $workgroup->name)
            ->map(function ($groups, $code) use ($user): array {
                $groupTotal = 0.0;
                $myTotal = 0.0;

                foreach ($groups as $group) {
                    $groupTotal += (float) $group->tasks()
                        ->where('status', '!=', 'completed')
                        ->sum('completion_percentage');

                    $myTotal += (float) $group->tasks()
                        ->where('status', '!=', 'completed')
                        ->where('assigned_to', $user->id)
                        ->sum('completion_percentage');
                }

                return [
                    'code' => $code,
                    'percent' => $groupTotal > 0 ? round($myTotal / $groupTotal * 100, 1) : 0,
                ];
            })
            ->values();

        // Same subject = same color in both charts (colors taken from your Figma)
        $palette = ['#d9481f', '#e8952e', '#6a9bd8', '#1f9e86', '#a9e5e0'];
        $subjectColors = $projectContribution->pluck('code')
            ->merge($subjectContribution->pluck('code'))
            ->unique()
            ->sort()
            ->values()
            ->mapWithKeys(fn ($code, $index) => [$code => $palette[$index % count($palette)]])
            ->all();

        return view('dashboard.student', [
            'tasks' => $tasks,
            'workgroups' => $workgroups,
            'trends' => $trends,
            'participation' => $participation,
            'cgpaGoal' => $user->cgpa_goal,
            'projectContribution' => $projectContribution,
            'subjectContribution' => $subjectContribution,
            'subjectColors' => $subjectColors,
        ]);
    }
}