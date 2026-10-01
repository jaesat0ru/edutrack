<?php

namespace App\Services;

use App\Models\PlagiarismCheck;
use App\Models\Report;
use App\Models\Workgroup;

class PlagiarismService
{
    public function __construct(
        private readonly SimilarityService $similarity,
        private readonly TextExtractionService $extractor,
        private readonly HistoryService $history,
    ) {}

    /**
     * Compare a report against the latest report of every other workgroup in
     * the same subject and persist the result as a PlagiarismCheck.
     */
    public function check(Report $report): PlagiarismCheck
    {
        $check = PlagiarismCheck::create([
            'report_id' => $report->id,
            'similarity_score' => 0,
            'status' => 'queued',
        ]);

        $check->update(['status' => 'processing']);

        try {
            $text = $report->extracted_text ?? $this->extractAndStore($report);

            if ($text === null) {
                $check->update([
                    'status' => 'failed',
                    'details' => ['error' => 'No extractable text was found in the PDF. Check that the PDF contains selectable text and try again.'],
                ]);

                return $check;
            }

            $matches = $this->compareAgainstPeers($report, $text);

            usort($matches, fn (array $a, array $b): int => $b['similarity'] <=> $a['similarity']);

            $score = $matches[0]['similarity'] ?? 0;

            $check->update([
                'similarity_score' => $score,
                'status' => 'completed',
                'details' => ['matches' => $matches],
            ]);

            $this->notify($report->workgroup, $score, $matches);
        } catch (\Throwable $e) {
            $check->update([
                'status' => 'failed',
                'details' => ['error' => $e->getMessage()],
            ]);
        }

        return $check->refresh();
    }

    /**
     * @return array<int, array{workgroup_id: int, workgroup: string, similarity: float}>
     */
    private function compareAgainstPeers(Report $report, string $text): array
    {
        $workgroup = $report->workgroup;

        if ($workgroup === null || $workgroup->subject_id === null) {
            return [];
        }

        $peerWorkgroupIds = Workgroup::query()
            ->where('subject_id', $workgroup->subject_id)
            ->whereKeyNot($workgroup->id)
            ->pluck('id');

        $peerReports = Report::query()
            ->whereIn('workgroup_id', $peerWorkgroupIds)
            ->latest()
            ->get()
            ->groupBy('workgroup_id')
            ->flatten();

        $matches = [];

        foreach ($peerReports as $peer) {
            if ($peer->id === $report->id) {
                continue;
            }

            $peerText = $peer->extracted_text ?? $this->extractAndStore($peer);

            if ($peerText === null) {
                continue;
            }

            $matches[] = [
                'workgroup_id' => $peer->workgroup_id,
                'workgroup' => $peer->workgroup?->name ?? "Workgroup #{$peer->workgroup_id}",
                'report_id' => $peer->id,
                'similarity' => $this->similarity->score($text, $peerText),
            ];
        }

        return $matches;
    }

    private function extractAndStore(Report $report): ?string
    {
        $text = $this->extractor->fromStoredFile($report->file_path);

        if ($text !== null) {
            $report->update(['extracted_text' => $text]);
        }

        return $text;
    }

    private function notify(Workgroup $workgroup, float $score, array $matches): void
    {
        $risk = match (true) {
            $score >= 60 => 'High',
            $score >= 30 => 'Medium',
            default => 'Low',
        };

        $this->history->recordForWorkgroup(
            $workgroup,
            'plagiarism',
            'Plagiarism check completed',
            "{$score}% similarity detected ({$risk} risk).",
        );

        if ($risk !== 'Low') {
            $top = $matches[0] ?? null;

            $this->history->recordForWorkgroup(
                $workgroup,
                'academic_risk',
                'Plagiarism risk',
                $top === null
                    ? "{$score}% similarity detected."
                    : "{$score}% similarity detected with {$top['workgroup']}.",
            );
        }
    }
}
