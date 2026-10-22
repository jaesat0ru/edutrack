<?php

namespace App\Http\Controllers;

use App\Services\ContributionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContributionController extends Controller
{
    // Heatmap color cutoffs = hours of work on ONE task.
    // Under 3 hours = Low, 3 up to 8 = Active, 8 or more = High.
    // Your team can change these two numbers whenever they decide on real limits.
    private const ACTIVE_FROM_HOURS = 3;
    private const HIGH_FROM_HOURS = 8;

    public function index(Request $request, ContributionService $contributionService): View
    {
        return view('dashboard.contribution', array_merge(
            $contributionService->forUser($request->user()),
            $this->heatmapData($request),
        ));
    }


    private function heatmapData(Request $request): array
    {
        $user = $request->user();

        $workgroups = $user->workgroups()->with('subject')->get();

        // Subjects shown in the dropdown (only the student's own subjects)
        $subjects = $workgroups
            ->map(fn ($workgroup) => $workgroup->subject?->code)
            ->filter()
            ->unique()
            ->values();

        // Use the subject chosen in the dropdown, or the first one by default
        $selectedSubject = $subjects->contains($request->query('subject'))
            ? $request->query('subject')
            : $subjects->first();

        $workgroup = $selectedSubject
            ? $workgroups->first(fn ($group) => $group->subject?->code === $selectedSubject)
            : null;

        $heatmap = null;

        if ($workgroup) {
            $tasks = $workgroup->tasks()
                ->orderBy('created_at')
                ->get(['id', 'title', 'assigned_to', 'actual_hours']);

            // The logged-in student is listed first
            $members = $workgroup->members()
                ->get(['id', 'name'])
                ->sortBy(fn ($member) => (int) $member->id === (int) $user->id ? 0 : 1)
                ->values();

            if ($tasks->isNotEmpty() && $members->isNotEmpty()) {
                $heatmap = [
                    'tasks' => $tasks->pluck('title')->all(),
                    'rows' => $members->map(fn ($member) => [
                        'name' => (int) $member->id === (int) $user->id ? 'You' : $member->name,
                        'cells' => $tasks->map(function ($task) use ($member) {
                            $hours = (int) $task->assigned_to === (int) $member->id
                                ? (float) $task->actual_hours
                                : 0.0;

                            return ['hours' => $hours, 'level' => $this->level($hours)];
                        })->all(),
                    ])->all(),
                ];
            }
        }

        return [
            'heatmapSubjects' => $subjects->all(),
            'selectedSubject' => $selectedSubject,
            'heatmap' => $heatmap,
        ];
    }

    private function level(float $hours): string
    {
        return match (true) {
            $hours >= self::HIGH_FROM_HOURS => 'high',
            $hours >= self::ACTIVE_FROM_HOURS => 'active',
            default => 'low',
        };
    }
}