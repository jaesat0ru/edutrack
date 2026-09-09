<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\Workgroup;
use App\Services\ContributionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Display tasks available to the current user.
     */
    public function index(Request $request): View
    {
        $tasks = $request->user()
            ->assignedTasks()
            ->latest()
            ->get();

        return view('tasks.index', compact('tasks'));
    }

    /**
     * Display tasks belonging to a workgroup.
     *
     * For Team Leaders and Lecturers.
     */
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

    /**
     * Show the create task form.
     */
    public function create(Workgroup $workgroup): View
    {
        Gate::authorize('create', Task::class);

        return view(
            'tasks.create',
            compact('workgroup')
        );
    }

    /**
     * Store a new task.
     */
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

    /**
     * Display a specific task.
     */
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

    /**
     * Show the edit task form.
     */
    public function edit(Task $task): View
    {
        Gate::authorize('update', $task);

        return view(
            'tasks.edit',
            compact('task')
        );
    }

    /**
     * Update a task.
     */
    public function update(
        UpdateTaskRequest $request,
        Task $task,
        ContributionService $contributionService
    ): RedirectResponse {
        Gate::authorize('update', $task);

        $task->update(
            $request->validated()
        );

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

    /**
     * Delete a task.
     */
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