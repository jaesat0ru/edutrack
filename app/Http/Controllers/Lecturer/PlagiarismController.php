<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\PlagiarismCheck;
use App\Models\Report;
use App\Models\Workgroup;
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

    public function checker(Request $request): View
    {
        $lecturerId = $request->user()->id;

        $workgroups = Workgroup::query()
            ->where('lecturer_id', $lecturerId)
            ->with('subject:id,code,name')
            ->orderBy('name')
            ->get(['id', 'subject_id', 'course_class_id', 'lecturer_id', 'name']);

        // Workgroups live in Firestore, so the lecturer's reports are matched by workgroup id.
        $lecturerGroupIds = Workgroup::query()->where('lecturer_id', $lecturerId)->pluck('id')->all();

        $checks = PlagiarismCheck::query()
            ->whereHas('report', fn ($query) => $query->whereIn('workgroup_id', $lecturerGroupIds))
            ->with('report')
            ->latest()
            ->limit(5)
            ->get();

        $latestScore = PlagiarismCheck::query()
            ->whereHas('report', fn ($query) => $query->whereIn('workgroup_id', $lecturerGroupIds))
            ->where('status', 'completed')
            ->where('details->outcome', 'similarity')
            ->latest()
            ->value('similarity_score');

        // Final PDFs submitted by team leaders for this lecturer's workgroups.
        $finalReports = Report::query()
            ->whereIn('id', Workgroup::query()
                ->where('lecturer_id', $lecturerId)
                ->whereNotNull('final_report_id')
                ->pluck('final_report_id'))
            ->with('plagiarismCheck')
            ->latest()
            ->get();

        return view('lecturer.plagiarism-checker', [
            'workgroups' => $workgroups,
            'checks' => $checks,
            'latestScore' => $latestScore === null ? null : (float) $latestScore,
            'finalReports' => $finalReports,
            'classes' => $this->classesWithGroups($lecturerId),
        ]);
    }

    /**
     * Compare two groups of the same class: score and the passages they share.
     */
    public function compare(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'left' => ['required', 'integer', 'exists:workgroups,id'],
            'right' => ['required', 'integer', 'exists:workgroups,id', 'different:left'],
        ], ['right.different' => 'Choose two different groups.']);

        $left = Workgroup::findOrFail($validated['left']);
        $right = Workgroup::findOrFail($validated['right']);
        Gate::authorize('view', $left);
        Gate::authorize('view', $right);

        if ($left->course_class_id === null || $left->course_class_id !== $right->course_class_id) {
            return response()->json(['message' => 'Choose two groups from the same class.'], 422);
        }

        foreach ([$left, $right] as $group) {
            if ($this->plagiarism->submissionFor($group) === null) {
                return response()->json(['message' => "{$group->name} has no PDF yet. The team leader submits the final file, or you can upload one below."], 422);
            }
        }

        $leftReport = $this->plagiarism->submissionFor($left);
        $rightReport = $this->plagiarism->submissionFor($right);
        $result = $this->plagiarism->comparePair($leftReport, $rightReport);

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        return response()->json([
            'left' => ['id' => $left->id, 'name' => $left->name, 'file' => $leftReport->title],
            'right' => ['id' => $right->id, 'name' => $right->name, 'file' => $rightReport->title],
            ...$result,
        ]);
    }

    /**
     * Compare every pair of this lecturer's groups in one class.
     */
    public function compareClass(Request $request, CourseClass $courseClass): JsonResponse
    {
        $groups = Workgroup::query()
            ->where('course_class_id', $courseClass->id)
            ->where('lecturer_id', $request->user()->id)
            ->with('finalReport')
            ->orderBy('name')
            ->get();

        if ($groups->isEmpty()) {
            return response()->json(['message' => 'You have no groups in this class.'], 403);
        }

        $groups->each(fn (Workgroup $group) => Gate::authorize('view', $group));

        return response()->json($this->plagiarism->compareGroups($groups));
    }

    /**
     * The lecturer's classes, each with its groups and the PDF that would be compared.
     *
     * @return \Illuminate\Support\Collection<int, array{id: int, label: string, groups: array<int, array>}>
     */
    private function classesWithGroups(int $lecturerId)
    {
        return Workgroup::query()
            ->where('lecturer_id', $lecturerId)
            ->whereNotNull('course_class_id')
            ->with(['courseClass:id,name,subject_id', 'subject:id,code', 'finalReport'])
            ->orderBy('name')
            ->get()
            ->groupBy('course_class_id')
            ->map(function ($groups, $classId): array {
                $first = $groups->first();

                return [
                    'id' => (int) $classId,
                    'label' => trim(($first->subject?->code ?? '').' · '.$first->classLabel(), ' ·'),
                    'groups' => $groups->map(function (Workgroup $group): array {
                        $report = $this->plagiarism->submissionFor($group);

                        return [
                            'id' => $group->id,
                            'name' => $group->name,
                            'file' => $report?->title,
                            'final' => $report !== null && $report->id === $group->final_report_id,
                            'date' => $report?->created_at?->format('d M Y'),
                        ];
                    })->values()->all(),
                ];
            })
            ->sortBy('label', SORT_NATURAL)
            ->values();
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

        $path = $file->store('reports', config('filesystems.uploads'));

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
