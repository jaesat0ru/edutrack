<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskActivityLog;
use App\Models\TaskSubmission;
use App\Services\ContributionService;
use App\Services\HistoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    /**
     * A student uploads proof of work (file and/or link) for their own task.
     */
    public function store(Request $request, Task $task, HistoryService $history): RedirectResponse
    {
        Gate::authorize('submit', $task);

        $tooBig = in_array($request->file('file')?->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);

        $validated = $request->validate([
            'file' => ['nullable', 'file', 'mimes:pdf,docx,png,jpg,jpeg', 'max:10240'],
            'link' => ['nullable', 'url:http,https', 'max:500'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'file.uploaded' => $tooBig
                ? 'The file must not be larger than 10 MB.'
                : 'The server could not receive the file. This is not a problem with your file. Please try again, or paste a link instead.',
            'file.mimes' => 'Upload a PDF, DOCX, PNG or JPG file.',
            'file.max' => 'The file must not be larger than 10 MB.',
            'link.url' => 'Enter a full link that starts with https://',
        ]);

        if (! $request->hasFile('file') && empty($validated['link'])) {
            throw ValidationException::withMessages([
                'file' => 'Upload a file or paste a link to show your work.',
            ]);
        }

        $path = null;
        $originalName = null;

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $originalName = $file->getClientOriginalName();
            $path = $file->store('submissions/'.$task->id, config('filesystems.uploads'));

            if ($path === false) {
                throw ValidationException::withMessages([
                    'file' => 'The file could not be saved. Please try again.',
                ]);
            }
        }

        TaskSubmission::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'file_path' => $path,
            'original_name' => $originalName,
            'link' => $validated['link'] ?? null,
            'note' => $validated['note'] ?? null,
            'status' => TaskSubmission::STATUS_SUBMITTED,
        ]);

        if ($task->status === 'pending') {
            $task->update(['status' => 'in_progress', 'completion_percentage' => 50]);
        }

        TaskActivityLog::create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'action' => 'proof_submitted',
        ]);

        $task->loadMissing('workgroup.teamLeader');
        $leader = $task->workgroup?->teamLeader;

        if ($leader !== null && $leader->id !== $request->user()->id) {
            // A contribution alert, so the leader's "Contribution alerts" switch controls it.
            $history->record(
                $leader,
                'contribution',
                $request->user()->name.' submitted proof',
                'Task "'.$task->title.'" is waiting for your review.',
                $task->workgroup,
            );
        }

        return redirect()
            ->route('tasks.show', $task)
            ->with('status', 'Your work was submitted. The team leader will review it.');
    }

    /**
     * The uploader removes a wrong file before the team leader reviews it.
     */
    public function destroy(TaskSubmission $submission): RedirectResponse
    {
        $task = $submission->task() ?? abort(404);

        Gate::authorize('deleteSubmission', [$task, $submission]);

        if ($submission->file_path !== null) {
            Storage::disk(config('filesystems.uploads'))->delete($submission->file_path);
        }

        $submission->delete();

        return redirect()
            ->route('tasks.show', $task)
            ->with('status', 'Your upload was deleted. You can upload the correct file now.');
    }

    /**
     * Leader approves a submission or asks for it to be redone.
     */
    public function review(
        Request $request,
        TaskSubmission $submission,
        ContributionService $contributions,
        HistoryService $history
    ): RedirectResponse {
        $task = $submission->task() ?? abort(404);

        Gate::authorize('review', $task);

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'review_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($submission->status !== TaskSubmission::STATUS_SUBMITTED) {
            return back()->withErrors(['decision' => 'This submission has already been reviewed.']);
        }

        $approve = $validated['decision'] === 'approve';

        $submission->update([
            'status' => $approve ? TaskSubmission::STATUS_APPROVED : TaskSubmission::STATUS_REJECTED,
            'review_note' => $validated['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        if ($approve) {
            $task->update(['status' => 'completed', 'completion_percentage' => 100]);
        } else {
            // A redo puts the task back to In progress, which is 50%.
            $task->update(['status' => 'in_progress', 'completion_percentage' => 50]);
        }

        $contributions->recalculateForTask($task);

        $student = $submission->user;

        if ($student !== null) {
            $history->record(
                $student,
                'contribution',
                $approve ? 'Your work was approved' : 'Please redo your work',
                'Task "'.$task->title.'"'.($validated['review_note'] ?? null ? ': '.$validated['review_note'] : '.'),
                $task->workgroup,
            );
        }

        return back()->with('status', $approve ? 'Submission approved.' : 'Sent back for changes.');
    }

    /**
     * Only the uploader, the group leader and the lecturer can open a file.
     */
    public function download(Request $request, TaskSubmission $submission): StreamedResponse
    {
        $task = $submission->task() ?? abort(404);

        Gate::authorize('viewSubmissions', $task);

        abort_unless(
            $submission->file_path !== null && Storage::disk(config('filesystems.uploads'))->exists($submission->file_path),
            404
        );

        return Storage::disk(config('filesystems.uploads'))->download(
            $submission->file_path,
            $submission->original_name ?? basename($submission->file_path)
        );
    }
}
