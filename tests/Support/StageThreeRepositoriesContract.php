<?php

namespace Tests\Support;

use App\Repositories\AcademicRecordRepository;
use App\Repositories\HistoryEventRepository;
use App\Repositories\PlagiarismCheckRepository;
use App\Repositories\ProgressTrendRepository;
use App\Repositories\ReportRepository;

/** Shared behaviour every Stage 3 repository (in-memory or Firestore) must have. */
trait StageThreeRepositoriesContract
{
    abstract protected function reports(): ReportRepository;

    abstract protected function plagiarismChecks(): PlagiarismCheckRepository;

    abstract protected function progressTrends(): ProgressTrendRepository;

    abstract protected function historyEvents(): HistoryEventRepository;

    abstract protected function academicRecords(): AcademicRecordRepository;

    public function test_reports_are_created_found_filtered_updated_and_deleted(): void
    {
        $first = $this->reports()->create(['workgroup_id' => '4', 'generated_by' => '9', 'title' => 'A', 'file_path' => 'a.pdf']);
        $second = $this->reports()->create(['workgroup_id' => 5, 'generated_by' => 9, 'title' => 'B']);

        $this->assertIsInt($first['id']);
        $this->assertSame(4, $first['workgroup_id']);
        $this->assertSame($first['id'], $this->reports()->find($first['id'])['id']);
        $this->assertSame([$first['id']], array_column($this->reports()->forWorkgroup(4), 'id'));
        $this->assertSame([$first['id'], $second['id']], array_column($this->reports()->forGenerator(9), 'id'));

        $this->assertSame('A2', $this->reports()->update($first['id'], ['title' => 'A2'])['title']);
        $this->assertNull($this->reports()->update(99999, ['title' => 'x']));

        $this->reports()->delete($first['id']);
        $this->assertNull($this->reports()->find($first['id']));
        $this->assertCount(1, $this->reports()->all());
    }

    public function test_plagiarism_checks_keep_details_and_filter_by_report(): void
    {
        $check = $this->plagiarismChecks()->create([
            'report_id' => '3', 'similarity_score' => '12.5', 'status' => 'completed', 'details' => ['matches' => 2],
        ]);
        $this->plagiarismChecks()->create(['report_id' => 4, 'status' => 'pending']);

        $this->assertSame(12.5, $check['similarity_score']);
        $this->assertSame(['matches' => 2], $this->plagiarismChecks()->find($check['id'])['details']);
        $this->assertSame([$check['id']], array_column($this->plagiarismChecks()->forReport(3), 'id'));

        $this->plagiarismChecks()->delete($check['id']);
        $this->assertSame([], $this->plagiarismChecks()->forReport(3));
    }

    public function test_progress_trends_filter_by_workgroup(): void
    {
        $trend = $this->progressTrends()->create(['workgroup_id' => '2', 'completion_percentage' => '50', 'recorded_at' => '2026-08-24']);
        $this->progressTrends()->create(['workgroup_id' => 3, 'completion_percentage' => 10, 'recorded_at' => '2026-08-24']);

        $this->assertSame(50.0, $trend['completion_percentage']);
        $this->assertSame([$trend['id']], array_column($this->progressTrends()->forWorkgroup(2), 'id'));
        $this->assertSame(75.0, $this->progressTrends()->update($trend['id'], ['completion_percentage' => 75])['completion_percentage']);
    }

    public function test_history_events_filter_by_user_and_workgroup(): void
    {
        $event = $this->historyEvents()->create(['user_id' => '6', 'workgroup_id' => '2', 'type' => 'task', 'title' => 'T', 'message' => 'M']);
        $this->historyEvents()->create(['user_id' => 7, 'workgroup_id' => 2, 'type' => 'task', 'title' => 'T2', 'message' => 'M2']);

        $this->assertSame([$event['id']], array_column($this->historyEvents()->forUser(6), 'id'));
        $this->assertCount(2, $this->historyEvents()->forWorkgroup(2));
        $this->assertSame([], $this->historyEvents()->forUser(99999));
    }

    public function test_academic_records_filter_by_user(): void
    {
        $record = $this->academicRecords()->create(['user_id' => '6', 'cgpa' => '3.5', 'recorded_at' => '2026-08-24']);
        $this->academicRecords()->create(['user_id' => 7, 'cgpa' => 2.9, 'recorded_at' => '2026-08-24']);

        $this->assertSame(3.5, $record['cgpa']);
        $this->assertSame([$record['id']], array_column($this->academicRecords()->forUser(6), 'id'));

        $this->academicRecords()->delete($record['id']);
        $this->assertSame([], $this->academicRecords()->forUser(6));
    }
}
