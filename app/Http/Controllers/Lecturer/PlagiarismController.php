<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\PlagiarismCheck;
use App\Models\Report;
use App\Models\Workgroup;
use App\Services\FirestoreWorkgroupCatalog;
use App\Services\PlagiarismService;
use App\Services\TextExtractionService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PlagiarismController extends Controller
{
    public function __construct(
        private readonly PlagiarismService $plagiarism,
        private readonly TextExtractionService $extractor,
    ) {}

    public function checker(Request $request, FirestoreWorkgroupCatalog $firestoreWorkgroups): View
    {
        $lecturerId = $request->user()->id;

        $sqlWorkgroups = Workgroup::query()
            ->where('lecturer_id', $lecturerId)
            ->with('subject:id,code,name')
            ->orderBy('name')
            ->get(['id', 'subject_id', 'lecturer_id', 'name']);
        $workgroups = $firestoreWorkgroups->existingInFirestore($sqlWorkgroups);

        $checks = PlagiarismCheck::query()
            ->whereHas('report.workgroup', fn ($query) => $query->where('lecturer_id', $lecturerId))
            ->with('report.workgroup:id,name,subject_id')
            ->latest()
            ->limit(5)
            ->get();

        $latestScore = PlagiarismCheck::query()
            ->whereHas('report.workgroup', fn ($query) => $query->where('lecturer_id', $lecturerId))
            ->where('status', 'completed')
            ->where('details->outcome', 'similarity')
            ->latest()
            ->value('similarity_score');

        // Final PDFs submitted by team leaders for this lecturer's workgroups.
        $finalReports = Report::query()
            ->whereIn('id', Workgroup::query()
                ->where('lecturer_id', $lecturerId)
                ->whereNotNull('final_report_id')
                ->select('final_report_id'))
            ->with(['workgroup:id,name,subject_id,lecturer_id,finalized_at','workgroup.subject:id,code,name', 'plagiarismCheck'])
            ->latest()
            ->get();

        return view('lecturer.plagiarism-checker', [
            'workgroups' => $workgroups,
            'checks' => $checks,
            'latestScore' => $latestScore === null ? null : (float) $latestScore,
            'finalReports' => $finalReports,
        ]);
    }

    /**
     * Recent check results across the lecturer's workgroups.
     */
    public function index(Request $request): JsonResponse
    {
        $checks = PlagiarismCheck::query()
            ->whereHas('report.workgroup', function ($query) use ($request): void {
                $query->where('lecturer_id', $request->user()->id);
            })
            ->with('report.workgroup:id,name')
            ->latest()
            ->limit(20)
            ->get();

        return response()->json([
            'checks' => $checks->map(fn (PlagiarismCheck $check): array => [
                'id' => $check->id,
                'report_id' => $check->report_id,
                'report_title' => $check->report?->title,
                'workgroup' => $check->report?->workgroup?->name,
                'similarity_score' => (float) $check->similarity_score,
                'status' => $check->status,
                'details' => $check->details,
                'created_at' => $check->created_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
    * Run a similarity check for an existing report, or accept a fresh PDF
    * upload for a workgroup and check it in one step.
     */
    public function store(Request $request): JsonResponse
    {
        $tooBig = in_array($request->file('file')?->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);

        $validated = $request->validate([
            'report_id' => ['required_without:file', 'nullable', 'exists:reports,id'],
            'workgroup_id' => ['required_with:file', 'nullable', 'exists:workgroups,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'file' => ['required_without:report_id', 'nullable', 'file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:5120'],
        ], [
            'file.uploaded' => $tooBig
                ? 'The PDF must not be larger than 5 MB.'
                : 'The server could not receive the PDF. This is not a problem with your file. Please try again.',
            'file.mimes' => 'The submission must be a PDF file.',
            'file.mimetypes' => 'The submission must be a valid PDF file.',
            'file.max' => 'The PDF must not be larger than 5 MB.',
        ], ['workgroup_id' => 'workgroup']);

        if ($request->hasFile('file')) {
            $workgroup = Workgroup::findOrFail($validated['workgroup_id']);
            Gate::authorize('view', $workgroup);

            $report = $this->createReportFromUpload($request, $workgroup, $validated['title'] ?? null);
        } else {
            $report = Report::findOrFail($validated['report_id']);
            Gate::authorize('view', $report->workgroup);
        }

        $check = $this->plagiarism->check($report);

        return response()->json([
            'check' => [
                'id' => $check->id,
                'report_id' => $check->report_id,
                'workgroup' => $report->workgroup?->name,
                'workgroup_id' => $report->workgroup_id,
                'subject_id' => $report->workgroup?->subject_id,
                'similarity_score' => (float) $check->similarity_score,
                'status' => $check->status,
                'details' => $check->details,
            ],
        ], $check->status === 'completed' ? 201 : 500);
    }

    private function createReportFromUpload(Request $request, Workgroup $workgroup, ?string $title): Report
    {
        $file = $request->file('file');

        $path = $file->store('reports', 'local');

        if ($path === false) {
            abort(500, 'The PDF could not be stored. Please try again.');
        }

        return Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $request->user()->id,
            'title' => $title ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'file_path' => $path,
            'extracted_text' => $this->extractor->fromUploadedFile($file),
        ]);
    }
}
