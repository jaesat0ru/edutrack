<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\ContributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $tasks = $request->user()->assignedTasks()->latest()->get();

        return view('tasks.index', compact('tasks'));
    }

    public function show(Request $request, Task $task): View
    {
        Gate::forUser($request->user())->authorize('view', $task);

        return view('tasks.show', compact('task'));
    }

    public function update(Request $request, Task $task, ContributionService $contributionService): RedirectResponse
    {
        Gate::forUser($request->user())->authorize('update', $task);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'due_date' => ['nullable', 'date'],
            'actual_hours' => ['nullable', 'numeric', 'min:0'],
            'completion_percentage' => ['required', 'integer', 'between:0,100'],
        ]);

        $task->update($validated);
        $contributionService->recalculateForTask($task);

        return redirect()
            ->route('tasks.show', $task)
            ->with('status', 'Task updated successfully.');
    }
}