<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Models\Workgroup;
use App\Services\ReportGenerationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ReportController extends Controller
{
    /** Where ReportGenerationService saves progress reports (uploaded PDFs live elsewhere). */
    public const GENERATED_PATH = 'reports/generated/';

    public function __construct(
        private readonly ReportGenerationService $reports,
    ) {}

    /**
     * Data for the report-generation screen: monitored workgroups and their
     * existing reports.
     */
    public function create(Request $request): JsonResponse
    {
        $workgroups = Workgroup::query()
            ->withCount('reports')
            ->where('lecturer_id', $request->user()->id)
            ->orderBy('name')
            ->get(['id', 'name', 'subject_id']);

        return response()->json([
            'workgroups' => $workgroups,
            'recent_reports' => Report::query()
                ->whereIn('workgroup_id', $workgroups->pluck('id'))
                ->with('workgroup:id,name')
                ->latest()
                ->limit(20)
                ->get(['id', 'workgroup_id', 'title', 'file_path', 'created_at']),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'workgroup_id' => ['required', 'exists:workgroups,id'],
        ]);

        $workgroup = Workgroup::findOrFail($validated['workgroup_id']);
        Gate::authorize('view', $workgroup);

        $report = $this->reports->generate($workgroup, $request->user());

        if (! $request->expectsJson()) {
            return redirect()->route('reports.show', $report)->with('status', 'Progress report generated.');
        }

        return response()->json([
            'report' => $report->only(['id', 'workgroup_id', 'title', 'file_path', 'created_at']),
        ], 201);
    }

    /** A generated progress report as a readable page the lecturer can print or save as PDF. */
    public function show(Report $report): View
    {
        Gate::authorize('view', $report->workgroup);

        abort_unless(
            str_starts_with($report->file_path, self::GENERATED_PATH) && Storage::disk(config('filesystems.uploads'))->exists($report->file_path),
            404,
        );

        return view('lecturer.report', [
            'report' => $report,
            'workgroup' => $report->workgroup->load(['subject', 'teamLeader', 'courseClass']),
            'data' => json_decode(Storage::disk(config('filesystems.uploads'))->get($report->file_path), true) ?? [],
        ]);
    }

    public function file(Report $report)
    {
        Gate::authorize('view', $report->workgroup);

        abort_unless(Storage::disk(config('filesystems.uploads'))->exists($report->file_path), 404);

        return Storage::disk(config('filesystems.uploads'))->download($report->file_path, basename($report->file_path));
    }
}
