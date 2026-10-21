<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskSubmission;
use App\Services\ContributionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContributionController extends Controller
{
    public function index(Request $request, ContributionService $contributionService): View
    {
        $data = $contributionService->forUser($request->user());

        $selectedId = $request->integer('workgroup') ?: null;

        if ($selectedId !== null && $data['heatmap']->contains('workgroup_id', $selectedId)) {
            $data['heatmap'] = $data['heatmap']->where('workgroup_id', $selectedId)->values();

            // Participation follows the chosen workgroup.
            $data['participation'] = $data['heatmap']
                ->flatMap(fn (array $group) => $group['members'])
                ->mapWithKeys(fn (array $member): array => [$member['id'] => $member['contribution']]);
        } else {
            $selectedId = null;
        }

        // Approved parts and hours per member, so the page can show who did their part.
        $tasks = Task::forWorkgroups($data['workgroups']->pluck('id'));
        $approvedTaskIds = TaskSubmission::forTasks($tasks->pluck('id'))
            ->filter(fn (TaskSubmission $submission): bool => $submission->status === TaskSubmission::STATUS_APPROVED)
            ->pluck('task_id')
            ->unique()
            ->all();
        $summary = [];

        foreach ($tasks->groupBy('workgroup_id') as $workgroupId => $groupTasks) {
            foreach ($groupTasks->groupBy('assigned_to') as $userId => $memberTasks) {
                $summary[$workgroupId][$userId] = [
                    'total' => $memberTasks->count(),
                    'approved' => $memberTasks->filter(fn (Task $task): bool => in_array($task->id, $approvedTaskIds, true))->count(),
                    'hours' => (float) $memberTasks->sum('actual_hours'),
                ];
            }
        }

        return view('dashboard.contribution', $data + [
            'summary' => $summary,
            'selectedWorkgroupId' => $selectedId,
        ]);
    }
}
