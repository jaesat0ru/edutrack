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
        $check = PlagiarismCheck::updateOrCreate(
            ['report_id' => $report->id],
            [
                'similarity_score' => 0,
                'status' => 'processing',
                'details' => null,
            ],
        );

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
            $hasComparableData = $matches !== [];
            $outcome = $hasComparableData ? 'similarity' : 'original';
            $message = $hasComparableData
                ? "{$score}% similarity detected."
                : 'No comparable submissions were available. The submission was marked as original.';

            $check->update([
                'similarity_score' => $score,
                'status' => 'completed',
                'details' => [
                    'outcome' => $outcome,
                    'message' => $message,
                    'matches' => $matches,
                ],
            ]);

            $this->notify($report->workgroup, $score, $matches, $hasComparableData);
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

        if ($workgroup === null || ($workgroup->course_class_id === null && $workgroup->subject_id === null)) {
            return [];
        }

        // Groups in the same class are compared; a group without a class falls back to its subject.
        $peerReports = Workgroup::query()
            ->when(
                $workgroup->course_class_id !== null,
                fn ($query) => $query->where('course_class_id', $workgroup->course_class_id),
                fn ($query) => $query->where('subject_id', $workgroup->subject_id),
            )
            ->whereKeyNot($workgroup->id)
            ->get()
            ->map(fn (Workgroup $peer): ?Report => $this->submissionFor($peer))
            ->filter();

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

    /**
     * The PDF that stands for a group: its final file when the leader submitted one,
     * otherwise the newest PDF uploaded for it.
     */
    public function submissionFor(Workgroup $workgroup): ?Report
    {
        $final = $workgroup->final_report_id !== null ? $workgroup->finalReport : null;

        if ($final !== null && str_ends_with(strtolower($final->file_path), '.pdf')) {
            return $final;
        }

        return $workgroup->reports()
            ->whereRaw('LOWER(file_path) LIKE ?', ['%.pdf'])
            ->latest()
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Compare two groups' PDFs, with the passages they share.
     *
     * @return array{score: float, risk: string, passages: array<int, string>, left_share: float, right_share: float}|array{error: string}
     */
    public function comparePair(Report $left, Report $right): array
    {
        $leftText = $left->extracted_text ?? $this->extractAndStore($left);
        $rightText = $right->extracted_text ?? $this->extractAndStore($right);

        if ($leftText === null || $rightText === null) {
            $missing = $leftText === null ? $left : $right;

            return ['error' => "No text could be read from \"{$missing->title}\". Check that the PDF has selectable text."];
        }

        $score = $this->similarity->score($leftText, $rightText);

        return [
            'score' => $score,
            'risk' => self::risk($score),
            ...$this->similarity->matchingPassages($leftText, $rightText),
        ];
    }

    /**
     * Every pair of groups in a list (one class), highest similarity first, and the groups
     * that have no PDF yet.
     *
     * @param  iterable<Workgroup>  $workgroups
     * @return array{pairs: array<int, array>, missing: array<int, string>}
     */
    public function compareGroups(iterable $workgroups): array
    {
        $ready = [];
        $missing = [];

        foreach ($workgroups as $workgroup) {
            $report = $this->submissionFor($workgroup);
            $text = $report ? ($report->extracted_text ?? $this->extractAndStore($report)) : null;

            if ($text === null) {
                $missing[] = $workgroup->name;
            } else {
                $ready[] = [$workgroup, $text];
            }
        }

        $pairs = [];

        for ($i = 0; $i < count($ready); $i++) {
            for ($j = $i + 1; $j < count($ready); $j++) {
                $score = $this->similarity->score($ready[$i][1], $ready[$j][1]);
                $pairs[] = [
                    'left' => ['id' => $ready[$i][0]->id, 'name' => $ready[$i][0]->name],
                    'right' => ['id' => $ready[$j][0]->id, 'name' => $ready[$j][0]->name],
                    'score' => $score,
                    'risk' => self::risk($score),
                ];
            }
        }

        usort($pairs, fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return ['pairs' => $pairs, 'missing' => $missing];
    }

    /** Same bands as the checker everywhere else: 60%+ High, 30%+ Medium. */
    public static function risk(float $score): string
    {
        return match (true) {
            $score >= 60 => 'High',
            $score >= 30 => 'Medium',
            default => 'Low',
        };
    }

    private function extractAndStore(Report $report): ?string
    {
        $text = $this->extractor->fromStoredFile($report->file_path);

        if ($text !== null) {
            $report->update(['extracted_text' => $text]);
        }

        return $text;
    }

    private function notify(Workgroup $workgroup, float $score, array $matches, bool $hasComparableData): void
    {
        if (! $hasComparableData) {
            $this->history->recordForWorkgroup(
                $workgroup,
                'plagiarism',
                'Submission marked as original',
                'No comparable submissions were available for this check.',
            );

            return;
        }

        $risk = self::risk($score);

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
