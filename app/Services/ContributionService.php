<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;

class ContributionService
{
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

    public function forUser(User $user): array
    {
        $tasks = $user->assignedTasks()->latest()->get();

        return [
            'tasks' => $tasks,
            'participation' => $tasks->groupBy('assigned_to')->map(fn ($userTasks): float => round((float) $userTasks->sum('contribution_score'), 2)),
        ];
    }
}