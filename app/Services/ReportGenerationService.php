<?php

namespace App\Services;

use App\Models\Report;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Support\Facades\Storage;

class ReportGenerationService
{
    public function __construct(
        private readonly GroupMonitoringService $monitoring,
        private readonly HistoryService $history,
        private readonly PlagiarismService $plagiarism,
    ) {}

    /**
     * Build a progress report for a workgroup: aggregated monitoring stats
     * and the progress trend, persisted as JSON alongside the Report record.
     */
    public function generate(Workgroup $workgroup, User $lecturer): Report
    {
        $plagiarismChecks = $workgroup->reports()
            ->whereRaw('LOWER(file_path) LIKE ?', ['%.pdf'])
            ->orderBy('id')
            ->get()
            ->map(function (Report $submission): array {
                $check = $this->plagiarism->check($submission);

                return [
                    'report_id' => $submission->id,
                    'similarity_score' => (float) $check->similarity_score,
                    'status' => $check->status,
                    'details' => $check->details,
                ];
            })
            ->values();

        $stats = $this->monitoring->statsFor($workgroup);

        $trend = $workgroup->progressTrends()
            ->orderBy('recorded_at')
            ->get(['recorded_at', 'completion_percentage'])
            ->map(fn ($point): array => [
                'date' => $point->recorded_at->toDateString(),
                'completion_percentage' => $point->completion_percentage,
            ]);

        $payload = [
            'workgroup' => $workgroup->name,
            'subject' => $workgroup->subject?->name,
            'subject_code' => $workgroup->subject?->code,
            'generated_by' => $lecturer->name,
            'generated_at' => now()->toIso8601String(),
            'stats' => [
                'overall_progress' => $stats['overall_progress'],
                'contribution_status' => $stats['contribution_status'],
                'plagiarism_risk' => $stats['plagiarism_risk'],
                'plagiarism_score' => $stats['plagiarism_score'],
                'status_label' => $stats['status_label'],
            ],
            'members' => $stats['members'],
            'alerts' => $stats['alerts'],
            'progress_trend' => $trend,
            'plagiarism_checks' => $plagiarismChecks,
        ];

        $path = 'reports/generated/'.now()->format('Ymd-His')."-workgroup-{$workgroup->id}.json";
        Storage::disk(config('filesystems.uploads'))->put($path, json_encode($payload, JSON_PRETTY_PRINT));

        $report = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $lecturer->id,
            'title' => sprintf(
                'Progress report — %s %s (%s)',
                $workgroup->subject?->code ?? 'Subject',
                $workgroup->name,
                now()->format('M d, Y'),
            ),
            'file_path' => $path,
        ]);

        $this->history->recordForWorkgroup(
            $workgroup,
            'report',
            'Progress report generated',
            'A new progress report is available for your group.',
        );

        return $report;
    }
}
