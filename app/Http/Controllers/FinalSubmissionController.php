<?php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Models\Task;
use App\Models\Workgroup;
use App\Services\HistoryService;
use App\Services\PlagiarismService;
use App\Services\TextExtractionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinalSubmissionController extends Controller
{
    /**
     * The team leader uploads the one merged PDF for the workgroup. It is stored
     * as a Report, so the lecturer's plagiarism checker can compare it with
     * other groups of the same subject.
     */
    public function store(
        Request $request,
        Workgroup $workgroup,
        TextExtractionService $extractor,
        PlagiarismService $plagiarism,
        HistoryService $history
    ): RedirectResponse {
        Gate::authorize('lead', $workgroup);

        if ($workgroup->isFinalized()) {
            throw ValidationException::withMessages([
                'file' => 'The final file for this workgroup was already submitted.',
            ]);
        }

        $tasks = $workgroup->tasks;
        $total = $tasks->count();
        $unapproved = $tasks->reject(fn (Task $task): bool => $task->hasApprovedSubmission())->count();

        if ($total === 0 || $unapproved > 0) {
            throw ValidationException::withMessages([
                'file' => 'Every member\'s part must be approved before you can submit the final file ('
                    .($total - $unapproved).' of '.$total.' approved).',
            ]);
        }

        $tooBig = in_array($request->file('file')?->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'file' => ['required', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:10240'],
        ], [
            'file.required' => 'Choose the merged PDF file.',
            'file.uploaded' => $tooBig
                ? 'The PDF must not be larger than 10 MB.'
                : 'The server could not receive the PDF. This is not a problem with your file. Please try again.',
            'file.mimes' => 'The final file must be a PDF.',
            'file.mimetypes' => 'The final file must be a valid PDF.',
            'file.max' => 'The PDF must not be larger than 10 MB.',
        ]);

        $file = $request->file('file');
        $path = $file->store('reports', config('filesystems.uploads'));

        if ($path === false) {
            throw ValidationException::withMessages([
                'file' => 'The PDF could not be saved. Please try again.',
            ]);
        }

        $report = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $request->user()->id,
            'title' => $validated['title'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_path' => $path,
            'extracted_text' => $extractor->fromUploadedFile($file),
        ]);

        $workgroup->update([
            'final_report_id' => $report->id,
            'finalized_at' => now(),
        ]);

        // Compare with the other groups straight away. A failed check must never
        // block the submission itself.
        try {
            $plagiarism->check($report);
        } catch (\Throwable $exception) {
            Log::warning('Automatic plagiarism check failed', [
                'report_id' => $report->id,
                'message' => $exception->getMessage(),
            ]);
        }

        $workgroup->load(['lecturer', 'teamLeader', 'members']);
        $history->recordForWorkgroup(
            $workgroup,
            'report',
            'Final file submitted',
            $workgroup->name.' submitted its final file. Tasks are now locked.'
        );

        return redirect()
            ->route('workgroups.tasks.index', $workgroup)
            ->with('success', 'Final file submitted. Your lecturer can now see it.');
    }

    /**
     * The lecturer reopens a wrong final file. The old PDF is kept as a normal
     * report (nothing is deleted); the group is unlocked so the team leader can
     * upload the correct one.
     */
    public function reopen(Workgroup $workgroup, HistoryService $history): RedirectResponse
    {
        Gate::authorize('reopen', $workgroup);

        $workgroup->update([
            'final_report_id' => null,
            'finalized_at' => null,
        ]);

        $workgroup->load(['lecturer', 'teamLeader', 'members']);
        $history->recordForWorkgroup(
            $workgroup,
            'report',
            'Final file reopened',
            'Your lecturer reopened the final file for '.$workgroup->name.'. The team leader can upload the correct PDF now.'
        );

        return redirect()
            ->to(route('lecturer.plagiarism.checker').'#final-submissions')
            ->with('status', $workgroup->name.' was reopened. The team leader can upload the correct PDF now.');
    }

    public function download(Request $request, Workgroup $workgroup): StreamedResponse
    {
        Gate::authorize('view', $workgroup);

        $report = $workgroup->finalReport;

        abort_unless(
            $report !== null && Storage::disk(config('filesystems.uploads'))->exists($report->file_path),
            404
        );

        return Storage::disk(config('filesystems.uploads'))->download($report->file_path, basename($report->file_path));
    }
}
