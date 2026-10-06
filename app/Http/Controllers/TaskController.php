<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\Workgroup;
use App\Services\ContributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $tasks = $request->user()
            ->assignedTasks()
            ->latest()
            ->get();

        return view('tasks.index', compact('tasks'));
    }

    public function workgroupIndex(Workgroup $workgroup): View
{
    $tasks = $workgroup->tasks()
        ->latest()
        ->get();

    return view(
        'tasks.index',
        compact('workgroup', 'tasks')
    );
}

    public function create(Workgroup $workgroup): View
    {
        Gate::authorize('create', Task::class);

        return view(
            'tasks.create',
            compact('workgroup')
        );
    }

    public function store(
        StoreTaskRequest $request,
        Workgroup $workgroup
    ): RedirectResponse {
        Gate::authorize('create', Task::class);

        $workgroup->tasks()->create(
            $request->validated()
        );

        return redirect()
            ->route(
                'workgroups.tasks.index',
                $workgroup
            )
            ->with(
                'success',
                'Task created successfully.'
            );
    }

    public function show(
        Request $request,
        Task $task
    ): View {
        Gate::forUser($request->user())
            ->authorize('view', $task);

        return view(
            'tasks.show',
            compact('task')
        );
    }

    public function edit(Task $task): View
    {
        Gate::authorize('update', $task);

        return view(
            'tasks.edit',
            compact('task')
        );
    }

    public function update(
        UpdateTaskRequest $request,
        Task $task,
        ContributionService $contributionService
    ): RedirectResponse {
        Gate::authorize('update', $task);

        $task->update(
            $request->validated()
        );

        if ($request->user()->role === 'team_member'
            && $task->assigned_to === $request->user()->id
            && $task->wasChanged(['status', 'actual_hours', 'completion_percentage'])) {
            TaskActivityLog::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'action' => 'progress_updated',
            ]);
        }

        $contributionService
            ->recalculateForTask($task);

        return redirect()
            ->route(
                'tasks.show',
                $task
            )
            ->with(
                'status',
                'Task updated successfully.'
            );
    }

    public function destroy(
        Task $task
    ): RedirectResponse {
        Gate::authorize('delete', $task);

        $task->delete();

        return redirect()
            ->route('tasks.index')
            ->with(
                'status',
                'Task deleted successfully.'
            );
    }
}