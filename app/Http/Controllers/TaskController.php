<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\ContributionService;
use App\Services\HistoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TaskController extends Controller
{
    private const STATUSES = ['pending', 'in_progress', 'completed'];

    /**
     * "My Tasks": every task assigned to the signed-in student, shown as a board.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $tasks = $user->assignedTasks()
            ->with(['workgroup.subject', 'latestSubmission'])
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->get();

        return view('tasks.index', [
            'tasks' => $tasks,
            'ledWorkgroups' => $user->ledWorkgroups()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Group page: board, member table, proof review and final submission.
     */
    public function workgroupIndex(Request $request, Workgroup $workgroup): View
    {
        Gate::authorize('view', $workgroup);

        $user = $request->user();
        $workgroup->load(['subject', 'teamLeader', 'lecturer', 'members', 'finalReport']);

        $tasks = $workgroup->tasks()
            ->with(['assignee', 'latestSubmission.user'])
            ->withExists(['submissions as has_approved' => fn ($query) => $query->where('status', TaskSubmission::STATUS_APPROVED)])
            ->orderByRaw('due_date IS NULL, due_date ASC')
            ->get();

        $approvedCount = $tasks->where('has_approved', true)->count();

        return view('tasks.workgroup', [
            'workgroup' => $workgroup,
            'tasks' => $tasks,
            'approvedCount' => $approvedCount,
            'canLead' => Gate::forUser($user)->allows('lead', $workgroup),
            'ledWorkgroups' => $user->ledWorkgroups()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request, Workgroup $workgroup): View
    {
        Gate::authorize('lead', $workgroup);

        $workgroup->load('members', 'teamLeader');

        return view('tasks.create', [
            'workgroup' => $workgroup,
            'people' => $workgroup->everyone(),
        ]);
    }

    public function store(
        StoreTaskRequest $request,
        Workgroup $workgroup,
        HistoryService $history
    ): RedirectResponse {
        Gate::authorize('lead', $workgroup);

        $data = $request->validated();
        $this->assertAssigneeBelongsTo($workgroup, (int) $data['assigned_to']);

        if ($workgroup->isFinalized()) {
            throw ValidationException::withMessages([
                'title' => 'This workgroup has already submitted its final file, so no new tasks can be added.',
            ]);
        }

        $task = $workgroup->tasks()->create($data + ['requires_proof' => true]);

        if ($task->assignee !== null) {
            $history->record(
                $task->assignee,
                'task',
                'New task: '.$task->title,
                'Your team leader assigned you a task in '.$workgroup->name.'.',
                $workgroup,
            );
        }

        return redirect()
            ->route('workgroups.tasks.index', $workgroup)
            ->with('success', 'Task created successfully.');
    }

    public function show(Request $request, Task $task): View
    {
        Gate::forUser($request->user())->authorize('view', $task);

        $task->load([
            'workgroup.subject',
            'workgroup.teamLeader',
            'assignee',
            'submissions.user',
            'comments.user',
        ]);

        $user = $request->user();

        return view('tasks.show', [
            'task' => $task,
            'canSubmit' => Gate::forUser($user)->allows('submit', $task),
            'canReview' => Gate::forUser($user)->allows('review', $task),
            'canUpdate' => Gate::forUser($user)->allows('update', $task),
            'canComment' => Gate::forUser($user)->allows('comment', $task),
            'isLeader' => $task->workgroup->isLedBy($user),
        ]);
    }

    public function edit(Request $request, Task $task): View
    {
        Gate::authorize('update', $task);

        $task->load('workgroup.members', 'workgroup.teamLeader');

        return view('tasks.edit', [
            'task' => $task,
            'people' => $task->workgroup->everyone(),
            'isLeader' => $task->workgroup->isLedBy($request->user()),
        ]);
    }

    public function update(
        UpdateTaskRequest $request,
        Task $task,
        ContributionService $contributionService
    ): RedirectResponse {
        Gate::authorize('update', $task);

        $user = $request->user();
        $data = $request->validated();

        if ($task->workgroup?->isLedBy($user)) {
            if (($data['assigned_to'] ?? null) === null) {
                unset($data['assigned_to']);
            } else {
                $this->assertAssigneeBelongsTo($task->workgroup, (int) $data['assigned_to']);
            }
        } else {
            // Only the team leader can hand a task to somebody else.
            unset($data['assigned_to']);
        }

        $task->update($data);

        if (in_array($user->role, ['team_member', 'team_leader'], true)
            && (int) $task->assigned_to === (int) $user->id
            && $task->wasChanged(['status', 'actual_hours', 'completion_percentage'])) {
            TaskActivityLog::create([
                'task_id' => $task->id,
                'user_id' => $user->id,
                'action' => 'progress_updated',
            ]);
        }

        $contributionService->recalculateForTask($task);

        return redirect()
            ->route('tasks.show', $task)
            ->with('status', 'Task updated successfully.');
    }

    /**
     * Board drag-and-drop / quick status buttons.
     */
    public function updateStatus(
        Request $request,
        Task $task,
        ContributionService $contributionService
    ): JsonResponse|RedirectResponse {
        Gate::authorize('update', $task);

        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', self::STATUSES)],
        ]);

        if ($validated['status'] === 'completed'
            && $task->requires_proof
            && ! $task->hasApprovedSubmission()) {
            $message = 'This task becomes Done only after the team leader approves your proof.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 422);
            }

            return back()->withErrors(['status' => $message]);
        }

        $task->status = $validated['status'];

        if ($task->status === 'completed') {
            $task->completion_percentage = 100;
        }

        $task->save();

        if ((int) $task->assigned_to === (int) $request->user()->id && $task->wasChanged('status')) {
            TaskActivityLog::create([
                'task_id' => $task->id,
                'user_id' => $request->user()->id,
                'action' => 'progress_updated',
            ]);
        }

        $contributionService->recalculateForTask($task);

        if ($request->expectsJson()) {
            return response()->json(['status' => $task->status]);
        }

        return back()->with('status', 'Task moved.');
    }

    public function destroy(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('delete', $task);

        $workgroup = $task->workgroup;
        $task->delete();

        return redirect()
            ->route('workgroups.tasks.index', $workgroup)
            ->with('status', 'Task deleted successfully.');
    }

    private function assertAssigneeBelongsTo(Workgroup $workgroup, int $userId): void
    {
        $belongs = $workgroup->members()->whereKey($userId)->exists()
            || (int) $workgroup->team_leader_id === $userId;

        if (! $belongs) {
            throw ValidationException::withMessages([
                'assigned_to' => 'Choose a person who belongs to this workgroup.',
            ]);
        }
    }
}
