<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TaskCommentController extends Controller
{
    public function store(Request $request, Task $task): RedirectResponse
    {
        Gate::authorize('comment', $task);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        TaskComment::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
        ]);

        return redirect()->to(route('tasks.show', $task).'#comments');
    }

    public function destroy(TaskComment $comment): RedirectResponse
    {
        $task = $comment->task() ?? abort(404);

        Gate::authorize('deleteComment', [$task, $comment]);

        $comment->delete();

        return redirect()
            ->to(route('tasks.show', $task).'#comments')
            ->with('status', 'Your comment was deleted.');
    }
}
