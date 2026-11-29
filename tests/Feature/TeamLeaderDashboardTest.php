<?php

namespace Tests\Feature;

use App\Models\PlagiarismCheck;
use App\Models\Report;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamLeaderDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_photos_and_initials_are_shown_on_the_leader_dashboard(): void
    {
        config([
            'filesystems.uploads_public' => 'photos',
            'filesystems.disks.photos' => [
                'driver' => 's3',
                'key' => 'test-key',
                'secret' => 'test-secret',
                'region' => 'auto',
                'bucket' => 'photos',
                'url' => 'https://photos.example.test',
            ],
        ]);
        $leader = User::factory()->create(['role' => 'team_member']);
        $withPhoto = User::factory()->create(['role' => 'team_member', 'name' => 'Alice', 'profile_photo_path' => 'profile-photos/alice.webp']);
        $withoutPhoto = User::factory()->create(['role' => 'team_member', 'name' => 'Bob', 'profile_photo_path' => null]);
        $workgroup = Workgroup::create(['team_leader_id' => $leader->id, 'name' => 'Photo Group']);
        $workgroup->members()->sync([$withPhoto->id, $withoutPhoto->id]);

        $this->actingAs($leader)->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('https://photos.example.test/profile-photos/alice.webp', false)
            ->assertSee('aria-hidden="true">B</span>', false);

        $withPhoto->update(['profile_photo_path' => 'profile-photos/updated.webp']);

        $this->actingAs($leader)->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('https://photos.example.test/profile-photos/updated.webp', false)
            ->assertDontSee('https://photos.example.test/profile-photos/alice.webp', false);
    }

    public function test_team_leader_sees_aggregate_group_performance_and_plagiarism_flags(): void
    {
        /** @var User $leader */
        $leader = User::factory()->create(['role' => 'team_leader']);
        /** @var User $firstMember */
        $firstMember = User::factory()->create(['role' => 'team_member', 'name' => 'First Member']);
        /** @var User $secondMember */
        $secondMember = User::factory()->create(['role' => 'team_member', 'name' => 'Second Member']);
        $subject = Subject::create(['code' => 'CS501', 'name' => 'Project Studio']);
        $workgroup = Workgroup::create([
            'subject_id' => $subject->id,
            'team_leader_id' => $leader->id,
            'name' => 'Studio Group',
        ]);
        $workgroup->members()->sync([$firstMember->id, $secondMember->id]);

        Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $firstMember->id,
            'title' => 'First task',
            'status' => 'in_progress',
            'completion_percentage' => 80,
            'contribution_score' => 50,
        ]);
        Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $secondMember->id,
            'title' => 'Second task',
            'status' => 'in_progress',
            'completion_percentage' => 40,
            'contribution_score' => 5,
        ]);

        $report = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $leader->id,
            'title' => 'Checked submission',
            'file_path' => 'reports/submission.pdf',
        ]);
        PlagiarismCheck::create([
            'report_id' => $report->id,
            'similarity_score' => 75,
            'status' => 'completed',
        ]);

        $this->actingAs($leader)
            ->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('Group Performance')
            ->assertSee('Studio Group')
            ->assertSee('60%')
            ->assertSee('Imbalanced')
            ->assertSee('High')
            ->assertSee('75.00%')
            ->assertSee('First Member')
            ->assertSee('Second Member');
    }

    public function test_team_leader_sees_no_data_available_without_led_workgroups(): void
    {
        /** @var User $leader */
        $leader = User::factory()->create(['role' => 'team_leader']);

        $this->actingAs($leader)
            ->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('No data available');
    }

    public function test_original_submission_without_comparison_data_is_not_shown_as_plagiarism_risk(): void
    {
        /** @var User $leader */
        $leader = User::factory()->create(['role' => 'team_leader']);
        $subject = Subject::create(['code' => 'CS502', 'name' => 'Research Studio']);
        $workgroup = Workgroup::create([
            'subject_id' => $subject->id,
            'team_leader_id' => $leader->id,
            'name' => 'Research Group',
        ]);
        $report = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $leader->id,
            'title' => 'Submission with no peers',
            'file_path' => 'reports/submission.pdf',
        ]);
        PlagiarismCheck::create([
            'report_id' => $report->id,
            'similarity_score' => 0,
            'status' => 'completed',
            'details' => [
                'outcome' => 'original',
                'message' => 'No comparable submissions were available.',
                'matches' => [],
            ],
        ]);

        $this->actingAs($leader)
            ->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('Plagiarism risk')
            ->assertSee('None')
            ->assertDontSee('>Low<');
    }
}
