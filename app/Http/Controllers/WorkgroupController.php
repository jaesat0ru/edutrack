<?php

namespace App\Http\Controllers;

use App\Models\Workgroup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WorkgroupController extends Controller
{
    public function manage(Workgroup $workgroup): JsonResponse
    {
        Gate::authorize('view', $workgroup);

        $workgroup->load(['subject', 'teamLeader', 'lecturer', 'members:id,name,email']);

        return response()->json([
            'workgroup' => [
                'id' => $workgroup->id,
                'name' => $workgroup->name,
                'subject' => $workgroup->subject?->only(['id', 'code', 'name']),
                'team_leader' => $workgroup->teamLeader?->only(['id', 'name']),
                'lecturer' => $workgroup->lecturer?->only(['id', 'name']),
            ],
            'members' => $workgroup->members->map(fn ($member) => $member->only(['id', 'name', 'email'])),
            'tasks' => $workgroup->tasks->map(fn ($task): array => [
                'id' => $task->id,
                'title' => $task->title,
                'status' => $task->status,
                'due_date' => $task->due_date,
                'assigned_to' => $task->assigned_to,
                'completion_percentage' => $task->completion_percentage,
            ])->values(),
        ]);
    }

    public function update(Request $request, Workgroup $workgroup): JsonResponse
    {
        Gate::authorize('update', $workgroup);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $workgroup->update($validated);

        return response()->json(['workgroup' => $workgroup->only(['id', 'name'])]);
    }

    public function progress(Workgroup $workgroup): JsonResponse
    {
        Gate::authorize('view', $workgroup);

        return response()->json([
            'workgroup' => $workgroup->only(['id', 'name']),
            'average_completion_percentage' => (int) round((float) ($workgroup->tasks->avg('completion_percentage') ?? 0)),
            'trends' => $workgroup->progressTrends()
                ->orderBy('recorded_at')
                ->get(['recorded_at', 'completion_percentage'])
                ->map(fn ($trend): array => [
                    'date' => $trend->recorded_at->toDateString(),
                    'completion_percentage' => $trend->completion_percentage,
                ]),
        ]);
    }

    public function storeProgress(Request $request, Workgroup $workgroup): JsonResponse
    {
        Gate::authorize('update', $workgroup);

        $validated = $request->validate([
            'recorded_at' => ['nullable', 'date'],
            'completion_percentage' => ['nullable', 'integer', 'between:0,100'],
        ]);

        $percentage = $validated['completion_percentage']
            ?? (int) round((float) ($workgroup->tasks->avg('completion_percentage') ?? 0));

        $trend = $workgroup->progressTrends()->updateOrCreate(
            ['recorded_at' => $validated['recorded_at'] ?? today()],
            ['completion_percentage' => $percentage],
        );

        return response()->json([
            'recorded_at' => $trend->recorded_at->toDateString(),
            'completion_percentage' => $trend->completion_percentage,
        ]);
    }
}
