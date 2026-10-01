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
            ->assertViewHas('workgroups', fn ($workgroups) => $workgroups->contains('id', $workgroup->id));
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