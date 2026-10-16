<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Models\Workgroup;
use App\Services\GroupMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MonitoringController extends Controller
{
    public function __construct(
        private readonly GroupMonitoringService $monitoring,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $subjectId = $request->integer('subject_id') ?: null;

        $subjectIds = Workgroup::query()
            ->when($user->role !== 'admin', fn ($query) => $query->where('lecturer_id', $user->id))
            ->pluck('subject_id')
            ->unique();

        return response()->json([
            'subjects' => Subject::query()
                ->whereIn('id', $subjectIds)
                ->orderBy('code')
                ->get(['id', 'code', 'name']),
            'workgroups' => $this->monitoring->forUser($user, $subjectId),
        ]);
    }

    public function show(Request $request, Workgroup $workgroup): JsonResponse
    {
        Gate::authorize('view', $workgroup);

        $stats = $this->monitoring->statsFor($workgroup);

        return response()->json($stats + [
            'recent_results' => $workgroup->reports()
                ->with('plagiarismCheck')
                ->latest()
                ->limit(10)
                ->get()
                ->map(fn ($report): array => [
                    'report_id' => $report->id,
                    'title' => $report->title,
                    'created_at' => $report->created_at->toIso8601String(),
                    'similarity_score' => $report->plagiarismCheck?->similarity_score,
                    'check_status' => $report->plagiarismCheck?->status,
                ]),
        ]);
    }
}
