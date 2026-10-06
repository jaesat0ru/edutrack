<?php

namespace Tests\Feature;

use App\Http\Controllers\Lecturer\SubjectTrendController;
use App\Models\PlagiarismCheck;
use App\Models\ProgressTrend;
use App\Models\Report;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\PlagiarismService;
use App\Services\TextExtractionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class PlagiarismAndSubjectTrendTest extends TestCase
{
    use RefreshDatabase;

    public function test_lecturer_can_open_the_plagiarism_checker_page(): void
    {
        /** @var User $lecturer */
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);

        $this->actingAs($lecturer)
            ->get(route('lecturer.plagiarism.checker'))
            ->assertOk()
            ->assertSee('Plagiarism Checker')
            ->assertSee('Group One')
            ->assertSee('N/A')
            ->assertViewHas('workgroups', fn ($workgroups) => $workgroups->contains('id', $workgroup->id));
    }

    public function test_checker_gauge_uses_the_latest_real_score_not_an_original_result(): void
    {
        /** @var User $lecturer */
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);
        $scoredReport = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Compared submission',
            'file_path' => 'reports/compared.pdf',
        ]);
        $originalReport = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Uncompared submission',
            'file_path' => 'reports/uncompared.pdf',
        ]);
        PlagiarismCheck::create([
            'report_id' => $scoredReport->id,
            'similarity_score' => 61.25,
            'status' => 'completed',
            'details' => ['outcome' => 'similarity'],
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-01 00:00:00',
        ]);
        PlagiarismCheck::create([
            'report_id' => $originalReport->id,
            'similarity_score' => 0,
            'status' => 'completed',
            'details' => ['outcome' => 'original'],
            'created_at' => '2026-02-01 00:00:00',
            'updated_at' => '2026-02-01 00:00:00',
        ]);

        $this->actingAs($lecturer)
            ->get(route('lecturer.plagiarism.checker'))
            ->assertOk()
            ->assertSee('data-score="61.25"', false)
            ->assertSee('61%', false);
    }

    public function test_lecturer_uploads_pdf_privately_linked_to_workgroup_and_subject(): void
    {
        Storage::fake('local');
        /** @var User $lecturer */
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);

        $this->mock(PlagiarismService::class, function ($mock): void {
            $mock->shouldReceive('check')->once()->andReturn(
                new PlagiarismCheck(['report_id' => 1, 'similarity_score' => 0, 'status' => 'completed'])
            );
        });

        $response = $this->actingAs($lecturer)->postJson(route('plagiarism.check'), [
            'workgroup_id' => $workgroup->id,
            'file' => UploadedFile::fake()->create('submission.pdf', 20, 'application/pdf'),
        ]);

        $response->assertCreated()
            ->assertJsonPath('check.workgroup_id', $workgroup->id)
            ->assertJsonPath('check.subject_id', $workgroup->subject_id);

        $report = Report::query()->firstOrFail();
        $this->assertSame($workgroup->id, $report->workgroup_id);
        $this->assertStringStartsWith('reports/', $report->file_path);
        $this->assertTrue(Storage::disk('local')->exists($report->file_path));
    }

    public function test_plagiarism_upload_rejects_non_pdf_with_clear_validation_error(): void
    {
        /** @var User $lecturer */
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);

        $this->actingAs($lecturer)->postJson(route('plagiarism.check'), [
            'workgroup_id' => $workgroup->id,
            'file' => UploadedFile::fake()->create('submission.txt', 20, 'text/plain'),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'The submission must be a PDF file.');
    }

    public function test_plagiarism_upload_rejects_pdf_larger_than_five_megabytes(): void
    {
        /** @var User $lecturer */
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);

        $this->actingAs($lecturer)->postJson(route('plagiarism.check'), [
            'workgroup_id' => $workgroup->id,
            'file' => UploadedFile::fake()->create('submission.pdf', 5121, 'application/pdf'),
        ])->assertUnprocessable()
            ->assertJsonPath('errors.file.0', 'The PDF must not be larger than 5 MB.');
    }

    public function test_similarity_check_compares_pdf_text_with_other_workgroups(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);
        $peerWorkgroup = Workgroup::create([
            'subject_id' => $workgroup->subject_id,
            'lecturer_id' => $lecturer->id,
            'name' => 'Group Two',
        ]);

        $submission = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Submission One',
            'file_path' => 'reports/submission-one.pdf',
        ]);
        Report::create([
            'workgroup_id' => $peerWorkgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Submission Two',
            'file_path' => 'reports/submission-two.pdf',
        ]);
        Report::create([
            'workgroup_id' => $peerWorkgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Generated report',
            'file_path' => 'reports/generated-report.json',
        ]);

        $this->mock(TextExtractionService::class, function ($mock): void {
            $mock->shouldReceive('fromStoredFile')->twice()->andReturn(
                'alpha beta gamma delta epsilon zeta eta theta iota kappa lambda',
                'alpha beta gamma delta epsilon zeta eta theta iota kappa lambda',
            );
        });

        $check = app(PlagiarismService::class)->check($submission);

        $this->assertSame('completed', $check->status);
        $this->assertSame(100.0, (float) $check->similarity_score);
        $this->assertCount(1, $check->details['matches']);
        $this->assertSame('Group Two', $check->details['matches'][0]['workgroup']);
    }

    public function test_similarity_score_uses_the_latest_peer_pdf_and_calculator_result(): void
    {
        /** @var User $lecturer */
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);
        $peerWorkgroup = Workgroup::create([
            'subject_id' => $workgroup->subject_id,
            'lecturer_id' => $lecturer->id,
            'name' => 'Group Two',
        ]);
        $leftText = 'one two three four five six seven eight nine ten eleven twelve thirteen fourteen fifteen';
        $latestPeerText = 'one two three four five six seven eight sixteen seventeen eighteen nineteen twenty twentyone twentytwo';

        $submission = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Submission One',
            'file_path' => 'reports/submission-one.pdf',
            'extracted_text' => $leftText,
        ]);
        $olderPeer = Report::create([
            'workgroup_id' => $peerWorkgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Older Submission',
            'file_path' => 'reports/older-submission.pdf',
            'extracted_text' => $leftText,
        ]);
        $olderPeer->forceFill([
            'created_at' => '2026-01-01 00:00:00',
            'updated_at' => '2026-01-01 00:00:00',
        ])->save();
        $latestPeer = Report::create([
            'workgroup_id' => $peerWorkgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Latest Submission',
            'file_path' => 'reports/latest-submission.pdf',
            'extracted_text' => $latestPeerText,
        ]);
        $latestPeer->forceFill([
            'created_at' => '2026-02-01 00:00:00',
            'updated_at' => '2026-02-01 00:00:00',
        ])->save();

        $check = app(PlagiarismService::class)->check($submission);

        $this->assertSame('completed', $check->status);
        $this->assertSame(30.0, (float) $check->similarity_score);
        $this->assertCount(1, $check->details['matches']);
        $this->assertSame($latestPeer->id, $check->details['matches'][0]['report_id']);
    }

    public function test_check_without_comparable_submissions_marks_submission_as_original(): void
    {
        /** @var User $lecturer */
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);
        $submission = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Original submission',
            'file_path' => 'reports/original.pdf',
            'extracted_text' => 'This is a sufficiently long extracted submission text for the similarity analysis.',
        ]);

        $check = app(PlagiarismService::class)->check($submission);

        $this->assertSame('completed', $check->status);
        $this->assertSame(0.0, (float) $check->similarity_score);
        $this->assertSame('original', $check->details['outcome']);
        $this->assertSame([], $check->details['matches']);

        $this->actingAs($lecturer)
            ->get(route('lecturer.plagiarism.checker'))
            ->assertOk()
            ->assertSee('Original')
            ->assertSee('No comparable submissions were available. The submission was marked as original.');
    }

    public function test_progress_report_generation_runs_similarity_checks_for_group_pdfs_only(): void
    {
        Storage::fake('local');
        /** @var User $lecturer */
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);
        $pdf = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Submission PDF',
            'file_path' => 'reports/submission.pdf',
        ]);
        Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Prior generated report',
            'file_path' => 'reports/generated/prior-report.json',
        ]);

        $this->mock(PlagiarismService::class, function ($mock) use ($pdf): void {
            $mock->shouldReceive('check')->once()->with(Mockery::on(
                fn (Report $report): bool => $report->is($pdf)
            ))->andReturn(new PlagiarismCheck([
                'report_id' => $pdf->id,
                'similarity_score' => 42.5,
                'status' => 'completed',
            ]));
        });

        $this->actingAs($lecturer)
            ->postJson(route('reports.store'), ['workgroup_id' => $workgroup->id])
            ->assertCreated()
            ->assertJsonPath('report.workgroup_id', $workgroup->id);
    }

    public function test_subject_trend_returns_chart_series_and_explicit_no_data_state(): void
    {
        /** @var User $lecturer */
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->createWorkgroup($lecturer);

        $this->actingAs($lecturer)
            ->getJson(route('lecturer.subjects.trend', $workgroup->subject_id))
            ->assertOk()
            ->assertJsonPath('status', 'no_data')
            ->assertJsonPath('message', 'No progress data available for this subject.')
            ->assertJsonPath('workgroups.0.latest_completion_percentage', null)
            ->assertJsonPath('workgroups.0.series', []);

        ProgressTrend::create([
            'workgroup_id' => $workgroup->id,
            'completion_percentage' => 65,
            'recorded_at' => '2026-09-30',
        ]);

        $this->actingAs($lecturer)
            ->getJson(route('lecturer.subjects.trend', $workgroup->subject_id))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('workgroups.0.latest_completion_percentage', 65)
            ->assertJsonPath('workgroups.0.series.0.date', '2026-09-30')
            ->assertJsonPath('workgroups.0.series.0.completion_percentage', 65);
    }

    public function test_subject_trend_returns_retryable_response_for_system_error(): void
    {
        /** @var Subject $subject */
        $subject = Mockery::mock(Subject::class)->makePartial();
        $subject->shouldReceive('workgroups')->once()->andThrow(new RuntimeException('Database unavailable'));

        $request = Request::create('/');
        $request->setUserResolver(fn () => (object) ['id' => 1, 'role' => 'admin']);

        $response = app(SubjectTrendController::class)->show($request, $subject);

        $this->assertSame(503, $response->getStatusCode());
        $this->assertSame([
            'status' => 'error',
            'message' => 'Unable to retrieve progress data right now. Please retry.',
            'retry' => true,
        ], $response->getData(true));
    }

    private function createWorkgroup(User $lecturer): Workgroup
    {
        $subject = Subject::create(['code' => 'CS301', 'name' => 'Research Methods']);

        return Workgroup::create([
            'subject_id' => $subject->id,
            'lecturer_id' => $lecturer->id,
            'name' => 'Group One',
        ]);
    }
}