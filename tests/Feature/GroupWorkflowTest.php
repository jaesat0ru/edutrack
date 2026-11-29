<?php

namespace Tests\Feature;

use App\Models\PlagiarismCheck;
use App\Models\Report;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\ContributionService;
use App\Services\PlagiarismService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery;
use RuntimeException;
use Tests\TestCase;

/**
 * The lecturer -> team leader -> member -> final submission flow.
 */
class GroupWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $lecturer;

    private User $leader;

    private User $member;

    private User $outsider;

    private Workgroup $workgroup;

    private Task $memberTask;

    private Task $leaderTask;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->lecturer = User::factory()->create(['role' => 'lecturer', 'name' => 'Lecturer One']);
        // Students keep the team_member account role; the leader is decided per workgroup.
        $this->leader = User::factory()->create(['role' => 'team_member', 'name' => 'Leader Lee']);
        $this->member = User::factory()->create(['role' => 'team_member', 'name' => 'Member Mina']);
        $this->outsider = User::factory()->create(['role' => 'team_member', 'name' => 'Outsider Omar']);

        $this->workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'WAD201', 'name' => 'Web Development'])->id,
            'lecturer_id' => $this->lecturer->id,
            'team_leader_id' => $this->leader->id,
            'name' => 'Alpha Team',
        ]);
        $this->workgroup->members()->sync([$this->leader->id, $this->member->id]);

        $this->leaderTask = $this->makeTask($this->leader, 'Leader part');
        $this->memberTask = $this->makeTask($this->member, 'Member part');
    }

    private function makeTask(User $user, string $title, array $extra = []): Task
    {
        return Task::create($extra + [
            'workgroup_id' => $this->workgroup->id,
            'assigned_to' => $user->id,
            'title' => $title,
            'status' => 'pending',
            'requires_proof' => true,
        ]);
    }

    private function submitProof(User $user, Task $task): TaskSubmission
    {
        $this->actingAs($user)
            ->post(route('submissions.store', $task), [
                'file' => UploadedFile::fake()->create('work.pdf', 100, 'application/pdf'),
                'note' => 'My part',
            ])
            ->assertRedirect(route('tasks.show', $task));

        return TaskSubmission::forTask($task->id)->last();
    }

    private function approve(User $leader, TaskSubmission $submission): void
    {
        $this->actingAs($leader)
            ->post(route('submissions.review', $submission), ['decision' => 'approve'])
            ->assertSessionHasNoErrors();
    }

    // ----- login, password reset -----

    public function test_each_account_goes_to_its_own_dashboard_with_only_email_and_password(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertDontSee('Who are you?')
            ->assertDontSee('name="account_type"', false);

        $admin = User::factory()->create(['role' => 'admin', 'password' => 'password123']);
        $lecturer = User::factory()->create(['role' => 'lecturer', 'password' => 'password123']);
        $member = User::factory()->create(['role' => 'team_member', 'password' => 'password123']);
        // A team leader is a student who leads a group; the account role stays team_member.
        $leader = User::factory()->create(['role' => 'team_member', 'password' => 'password123']);
        $subject = Subject::create(['code' => 'LOGIN101', 'name' => 'Login Test Subject']);
        Workgroup::create(['subject_id' => $subject->id, 'lecturer_id' => $lecturer->id, 'team_leader_id' => $leader->id, 'name' => 'Alpha Team']);

        foreach ([
            [$admin, 'admin.dashboard'],
            [$lecturer, 'lecturer.dashboard'],
            [$member, 'student-dashboard'],
            [$leader, 'student-dashboard'],
        ] as [$user, $dashboard]) {
            $this->post('/login', ['email' => $user->email, 'password' => 'password123'])
                ->assertRedirect(route($dashboard));
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
    }

    public function test_a_student_cannot_reach_admin_by_sending_an_account_type(): void
    {
        $student = User::factory()->create(['role' => 'team_member', 'password' => 'password123']);

        // An old or tampered form field is ignored: the account's own role decides.
        $this->post('/login', [
            'email' => $student->email,
            'password' => 'password123',
            'account_type' => 'admin',
        ])->assertRedirect(route('student-dashboard'));

        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_wrong_password_gets_one_plain_message_that_reveals_nothing(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer', 'password' => 'password123']);

        $this->from(route('login'))->post('/login', ['email' => $lecturer->email, 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);

        $this->from(route('login'))->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => 'The email or password is incorrect.']);

        $this->assertGuest();
    }

    public function test_forgot_password_page_exists(): void
    {
        $this->get(route('password.request'))->assertOk()->assertSee('Send link');
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@b.test']))->assertOk()->assertSee('New password');
    }

    // ----- lecturer assignment -> SQL tasks and leader -----

    public function test_lecturer_assignment_creates_sql_tasks_sets_the_leader_and_students_see_them(): void
    {
        $newLeader = User::factory()->create(['role' => 'team_member']);
        $this->workgroup->members()->attach($newLeader->id);

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.tasks.store'), [
                'workgroup_id' => $this->workgroup->id,
                'task_name' => 'Design database',
                'deadline' => '2026-11-10T14:30',
                'member_ids' => [$this->member->id, $newLeader->id],
                'team_leader_id' => $newLeader->id,
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHas('status', 'Task assigned successfully.');

        $this->assertSame($newLeader->id, $this->workgroup->fresh()->team_leader_id);
        $this->assertSame('team_member', $newLeader->fresh()->role);
        $this->assertFirestoreHas('tasks', [
            'workgroup_id' => $this->workgroup->id,
            'assigned_to' => $this->member->id,
            'title' => 'Design database',
            'requires_proof' => 1,
        ]);
        $this->assertFirestoreHas('tasks', ['assigned_to' => $newLeader->id, 'title' => 'Design database']);

        $this->actingAs($this->member)->get(route('tasks.index'))->assertOk()->assertSee('Design database');
        $this->actingAs($newLeader)->get(route('workgroups.tasks.index', $this->workgroup))->assertOk();
    }

    // ----- group page access -----

    public function test_only_group_people_and_the_owning_lecturer_open_the_group_page(): void
    {
        $url = route('workgroups.tasks.index', $this->workgroup);

        $this->actingAs($this->leader)->get($url)->assertOk()->assertSee('Final submission');
        $this->actingAs($this->member)->get($url)->assertOk();
        $this->actingAs($this->lecturer)->get($url)->assertOk();
        $this->actingAs($this->outsider)->get($url)->assertForbidden();
    }

    public function test_only_the_workgroup_leader_can_create_tasks(): void
    {
        $this->actingAs($this->leader)->get(route('workgroups.tasks.create', $this->workgroup))->assertOk();
        $this->actingAs($this->member)->get(route('workgroups.tasks.create', $this->workgroup))->assertForbidden();
        $this->actingAs($this->lecturer)->get(route('workgroups.tasks.create', $this->workgroup))->assertForbidden();

        $this->actingAs($this->leader)
            ->post(route('workgroups.tasks.store', $this->workgroup), [
                'title' => 'Write chapter 4',
                'status' => 'pending',
                'assigned_to' => $this->member->id,
            ])
            ->assertRedirect(route('workgroups.tasks.index', $this->workgroup));

        $this->assertFirestoreHas('tasks', ['title' => 'Write chapter 4', 'requires_proof' => 1]);

        // A person outside the workgroup cannot be assigned.
        $this->actingAs($this->leader)
            ->post(route('workgroups.tasks.store', $this->workgroup), [
                'title' => 'Bad assignee',
                'status' => 'pending',
                'assigned_to' => $this->outsider->id,
            ])
            ->assertSessionHasErrors('assigned_to');
    }

    // ----- proof upload -----

    public function test_member_uploads_proof_for_their_own_task_only(): void
    {
        $submission = $this->submitProof($this->member, $this->memberTask);

        $this->assertSame('submitted', $submission->status);
        Storage::disk('local')->assertExists($submission->file_path);
        $this->assertSame('in_progress', $this->memberTask->fresh()->status);

        $this->actingAs($this->outsider)
            ->post(route('submissions.store', $this->memberTask), ['link' => 'https://example.com/work'])
            ->assertForbidden();

        $this->actingAs($this->leader)
            ->post(route('submissions.store', $this->memberTask), ['link' => 'https://example.com/work'])
            ->assertForbidden();
    }

    public function test_proof_must_be_a_supported_file_or_a_safe_link(): void
    {
        $this->actingAs($this->member)
            ->post(route('submissions.store', $this->memberTask), [
                'file' => UploadedFile::fake()->create('virus.exe', 10, 'application/octet-stream'),
            ])
            ->assertSessionHasErrors('file');

        $this->actingAs($this->member)
            ->post(route('submissions.store', $this->memberTask), ['note' => 'nothing attached'])
            ->assertSessionHasErrors('file');

        $this->actingAs($this->member)
            ->post(route('submissions.store', $this->memberTask), ['link' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('link');

        $this->actingAs($this->member)
            ->post(route('submissions.store', $this->memberTask), [
                'file' => UploadedFile::fake()->create('big.pdf', 10241, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertFirestoreCount('task_submissions', 0);
    }

    public function test_proof_upload_shows_clear_message_when_php_rejects_the_file(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'proof');
        $broken = new UploadedFile($path, 'work.pdf', 'application/pdf', UPLOAD_ERR_NO_TMP_DIR, true);

        $this->actingAs($this->member)
            ->post(route('submissions.store', $this->memberTask), ['file' => $broken])
            ->assertSessionHasErrors([
                'file' => 'The server could not receive the file. This is not a problem with your file. Please try again, or paste a link instead.',
            ]);

        // Only a file that PHP really rejected for its size gets the size message.
        $tooBig = new UploadedFile($path, 'work.pdf', 'application/pdf', UPLOAD_ERR_INI_SIZE, true);

        $this->actingAs($this->member)
            ->post(route('submissions.store', $this->memberTask), ['file' => $tooBig])
            ->assertSessionHasErrors(['file' => 'The file must not be larger than 10 MB.']);

        $this->assertFirestoreCount('task_submissions', 0);
        @unlink($path);
    }

    public function test_artisan_serve_passes_the_temp_folder_to_php(): void
    {
        $passed = array_map('strtoupper', \Illuminate\Foundation\Console\ServeCommand::$passthroughVariables);

        $this->assertContains('TEMP', $passed);
        $this->assertContains('TMP', $passed);
    }

    public function test_leader_can_upload_proof_for_their_own_task(): void
    {
        $this->submitProof($this->leader, $this->leaderTask);

        $this->assertFirestoreHas('task_submissions', ['task_id' => $this->leaderTask->id, 'user_id' => $this->leader->id]);
    }

    public function test_proof_files_are_private_to_the_uploader_leader_and_lecturer(): void
    {
        $submission = $this->submitProof($this->member, $this->memberTask);
        $url = route('submissions.download', $submission);

        $this->actingAs($this->member)->get($url)->assertOk();
        $this->actingAs($this->leader)->get($url)->assertOk();
        $this->actingAs($this->lecturer)->get($url)->assertOk();
        $this->actingAs($this->outsider)->get($url)->assertForbidden();

        // A teammate in the SAME group cannot open someone else's proof or task page either.
        $teammate = User::factory()->create(['role' => 'team_member', 'name' => 'Teammate Tia']);
        $this->workgroup->members()->attach($teammate->id);
        $this->actingAs($teammate)->get($url)->assertForbidden();
        $this->actingAs($teammate)->get(route('tasks.show', $this->memberTask))->assertForbidden();
    }

    public function test_on_the_group_page_teammates_see_only_the_status_of_each_others_proof(): void
    {
        $teammate = User::factory()->create(['role' => 'team_member', 'name' => 'Teammate Tia']);
        $this->workgroup->members()->attach($teammate->id);
        $submission = $this->submitProof($this->member, $this->memberTask);
        $submission->update(['link' => 'https://docs.google.com/document/d/member-part']);
        $page = route('workgroups.tasks.index', $this->workgroup);
        $download = route('submissions.download', $submission);

        // A teammate sees that the work is waiting, but not the file, the link or the note.
        $this->actingAs($teammate)->get($page)->assertOk()
            ->assertSee('Waiting for review')
            ->assertDontSee($download, false)
            ->assertDontSee('https://docs.google.com/document/d/member-part', false)
            ->assertDontSee('My part');

        // The uploader, the leader and the lecturer still see everything.
        foreach ([$this->member, $this->leader, $this->lecturer] as $person) {
            $this->actingAs($person)->get($page)->assertOk()
                ->assertSee($download, false)
                ->assertSee('https://docs.google.com/document/d/member-part', false)
                ->assertSee('My part');
        }
    }

    // ----- leader review -----

    public function test_only_the_workgroup_leader_reviews_proof(): void
    {
        $submission = $this->submitProof($this->member, $this->memberTask);

        $this->actingAs($this->member)
            ->post(route('submissions.review', $submission), ['decision' => 'approve'])
            ->assertForbidden();

        $otherLeader = User::factory()->create(['role' => 'team_leader']);
        $this->actingAs($otherLeader)
            ->post(route('submissions.review', $submission), ['decision' => 'approve'])
            ->assertForbidden();

        $this->actingAs($this->lecturer)
            ->post(route('submissions.review', $submission), ['decision' => 'approve'])
            ->assertForbidden();

        $this->assertSame('submitted', $submission->fresh()->status);
    }

    public function test_leader_approves_or_requests_a_redo(): void
    {
        $submission = $this->submitProof($this->member, $this->memberTask);

        $this->actingAs($this->leader)
            ->post(route('submissions.review', $submission), ['decision' => 'reject', 'review_note' => 'Add references'])
            ->assertSessionHasNoErrors();

        $this->assertSame('rejected', $submission->fresh()->status);
        $this->assertSame('Add references', $submission->fresh()->review_note);
        $this->assertSame('in_progress', $this->memberTask->fresh()->status);

        $second = $this->submitProof($this->member, $this->memberTask);
        $this->approve($this->leader, $second);

        $this->assertSame('approved', $second->fresh()->status);
        $this->assertSame('completed', $this->memberTask->fresh()->status);
        $this->assertSame(100, $this->memberTask->fresh()->completion_percentage);

        // Reviewed once: a second review is refused.
        $this->actingAs($this->leader)
            ->post(route('submissions.review', $second), ['decision' => 'reject'])
            ->assertSessionHasErrors('decision');

        // After approval the member cannot upload more proof.
        $this->actingAs($this->member)
            ->post(route('submissions.store', $this->memberTask), ['link' => 'https://example.com/again'])
            ->assertForbidden();
    }

    // ----- contribution -----

    public function test_contribution_counts_only_approved_work_for_tasks_that_need_proof(): void
    {
        $this->memberTask->update(['completion_percentage' => 100, 'status' => 'completed']);
        $this->leaderTask->update(['completion_percentage' => 100, 'status' => 'completed']);

        $submission = $this->submitProof($this->member, $this->memberTask);
        $this->memberTask->update(['completion_percentage' => 100]);

        $rows = app(ContributionService::class)
            ->memberRowsFor($this->workgroup, $this->workgroup->members()->get())
            ->keyBy('id');

        // Nobody is approved yet, so nobody has completion points (only activity counts).
        $this->assertSame(0.0, (float) $rows[$this->leader->id]['task_completion']);
        $this->assertSame(0.0, (float) $rows[$this->member->id]['task_completion']);

        $this->approve($this->leader, $submission);

        $rows = app(ContributionService::class)
            ->memberRowsFor($this->workgroup, $this->workgroup->members()->get())
            ->keyBy('id');

        $this->assertSame(100.0, (float) $rows[$this->member->id]['task_completion']);
        $this->assertSame(0.0, (float) $rows[$this->leader->id]['task_completion']);
        $this->assertGreaterThan($rows[$this->leader->id]['contribution'], $rows[$this->member->id]['contribution']);
    }

    public function test_member_photos_appear_on_contribution_and_workgroup_pages(): void
    {
        $this->member->update(['profile_photo_path' => 'profile-photos/member.webp']);
        $url = asset('storage/profile-photos/member.webp');

        $response = $this->actingAs($this->leader)->get(route('contribution.index'))
            ->assertOk()
            ->assertSee($url, false)
            ->assertSee('aria-hidden="true">L</span>', false);
        $this->assertSame(2, substr_count($response->getContent(), $url));

        $this->actingAs($this->leader)->get(route('workgroups.tasks.index', $this->workgroup))
            ->assertOk()
            ->assertSee($url, false)
            ->assertSee('aria-hidden="true">L</span>', false);
    }

    public function test_contribution_page_shows_real_member_names(): void
    {
        $this->actingAs($this->member)
            ->get(route('contribution.index'))
            ->assertOk()
            ->assertSee('Leader Lee')
            ->assertSee('Member Mina')
            ->assertSee('Group Members Participation');
    }

    public function test_heatmap_shows_a_box_for_each_task_and_only_approved_work_is_done(): void
    {
        TaskSubmission::create([
            'task_id' => $this->memberTask->id,
            'user_id' => $this->member->id,
            'link' => 'https://example.com/proof',
            'status' => TaskSubmission::STATUS_APPROVED,
        ]);
        $this->leaderTask->update(['status' => 'in_progress', 'completion_percentage' => 100]);
        $this->makeTask($this->member, 'Not started part');

        $this->actingAs($this->member)
            ->get(route('contribution.index'))
            ->assertOk()
            ->assertSee('Leader part')
            ->assertSee('Not started part')
            ->assertSee('eu-heat--done', false)
            ->assertSee('eu-heat--progress', false)
            ->assertSee('eu-heat--todo', false)
            ->assertDontSee('eu-bar__fill', false)
            ->assertViewHas('taskGrid', function (array $taskGrid): bool {
                $levels = array_column($taskGrid[$this->workgroup->id], 'level', 'title');

                return $levels === ['Leader part' => 'progress', 'Member part' => 'done', 'Not started part' => 'todo'];
            });
    }

    public function test_heatmap_keeps_each_members_share(): void
    {
        $this->actingAs($this->member)
            ->get(route('contribution.index'))
            ->assertOk()
            ->assertSee('fair share is 50% each')
            ->assertSee('Member Mina (you)');
    }

    public function test_heatmap_never_shows_another_groups_tasks(): void
    {
        $other = Workgroup::create([
            'subject_id' => $this->workgroup->subject_id,
            'lecturer_id' => $this->lecturer->id,
            'team_leader_id' => $this->outsider->id,
            'name' => 'Other Team',
        ]);
        $other->members()->sync([$this->outsider->id]);
        Task::create([
            'workgroup_id' => $other->id,
            'assigned_to' => $this->outsider->id,
            'title' => 'Secret part',
            'status' => 'pending',
        ]);

        $this->actingAs($this->member)
            ->get(route('contribution.index'))
            ->assertOk()
            ->assertDontSee('Secret part')
            ->assertViewHas('taskGrid', fn (array $taskGrid): bool => ! array_key_exists($other->id, $taskGrid));
    }

    public function test_heatmap_says_so_when_a_group_has_no_tasks(): void
    {
        $this->memberTask->delete();
        $this->leaderTask->delete();

        $this->actingAs($this->member)
            ->get(route('contribution.index'))
            ->assertOk()
            ->assertSee('No tasks in this workgroup yet.')
            ->assertSee('Member Mina');
    }

    public function test_each_sidebar_link_has_its_own_icon(): void
    {
        foreach ([$this->member, $this->leader] as $student) {
            $html = $this->actingAs($student)->get(route('contribution.index'))->assertOk()->getContent();

            preg_match_all('/<img src="[^"]*\/icons\/([^"]+)" alt="" class="sidebar__link-icon">/', $html, $icons);

            $this->assertSame(array_unique($icons[1]), $icons[1]);
            $this->assertContains('check-list.svg', $icons[1]);
            $this->assertContains('chart.svg', $icons[1]);
        }
    }

    public function test_contribution_page_explains_the_score_the_app_really_uses(): void
    {
        $this->actingAs($this->member)
            ->get(route('contribution.index'))
            ->assertOk()
            ->assertSee("share of the group's approved task completion", false)
            ->assertDontSee('50% activity');
    }

    // ----- board -----

    public function test_member_moves_own_task_but_cannot_mark_it_done_without_approval(): void
    {
        $this->actingAs($this->member)
            ->patchJson(route('tasks.status', $this->memberTask), ['status' => 'in_progress'])
            ->assertOk();

        $this->actingAs($this->member)
            ->patchJson(route('tasks.status', $this->memberTask), ['status' => 'completed'])
            ->assertStatus(422);

        $this->actingAs($this->outsider)
            ->patchJson(route('tasks.status', $this->memberTask), ['status' => 'in_progress'])
            ->assertForbidden();

        $this->assertSame('in_progress', $this->memberTask->fresh()->status);
    }

    // ----- final submission -----

    public function test_final_file_is_blocked_until_every_part_is_approved(): void
    {
        $this->actingAs($this->leader)
            ->post(route('final.store', $this->workgroup), [
                'file' => UploadedFile::fake()->create('final.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('reports', 0);
        $this->assertNull($this->workgroup->fresh()->finalized_at);
    }

    public function test_leader_submits_the_final_file_and_the_workgroup_is_locked(): void
    {
        $this->mock(PlagiarismService::class, function ($mock): void {
            $mock->shouldReceive('check')->once()->andReturn(new PlagiarismCheck);
        });

        $this->approve($this->leader, $this->submitProof($this->leader, $this->leaderTask));
        $this->approve($this->leader, $this->submitProof($this->member, $this->memberTask));

        // A member cannot submit the final file.
        $this->actingAs($this->member)
            ->post(route('final.store', $this->workgroup), [
                'file' => UploadedFile::fake()->create('final.pdf', 200, 'application/pdf'),
            ])
            ->assertForbidden();

        // It must be a PDF.
        $this->actingAs($this->leader)
            ->post(route('final.store', $this->workgroup), [
                'file' => UploadedFile::fake()->create('final.docx', 200, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
            ])
            ->assertSessionHasErrors('file');

        $this->actingAs($this->leader)
            ->post(route('final.store', $this->workgroup), [
                'title' => 'Alpha final report',
                'file' => UploadedFile::fake()->create('final.pdf', 200, 'application/pdf'),
            ])
            ->assertRedirect(route('workgroups.tasks.index', $this->workgroup));

        $workgroup = $this->workgroup->fresh();
        $report = Report::query()->where('workgroup_id', $workgroup->id)->firstOrFail();

        $this->assertNotNull($workgroup->finalized_at);
        $this->assertSame($report->id, $workgroup->final_report_id);
        $this->assertSame('Alpha final report', $report->title);
        Storage::disk('local')->assertExists($report->file_path);

        // Tasks are read-only now.
        $this->actingAs($this->member)
            ->put(route('tasks.update', $this->memberTask), [
                'title' => 'Changed', 'status' => 'pending', 'completion_percentage' => 0,
            ])
            ->assertForbidden();

        $this->actingAs($this->leader)
            ->post(route('workgroups.tasks.store', $this->workgroup), [
                'title' => 'Late task', 'status' => 'pending', 'assigned_to' => $this->member->id,
            ])
            ->assertSessionHasErrors('title');

        // It cannot be submitted twice, but the group and the lecturer can download it.
        $this->actingAs($this->leader)
            ->post(route('final.store', $this->workgroup), [
                'file' => UploadedFile::fake()->create('again.pdf', 200, 'application/pdf'),
            ])
            ->assertSessionHasErrors('file');

        $this->actingAs($this->member)->get(route('final.download', $this->workgroup))->assertOk();
        $this->actingAs($this->lecturer)->get(route('final.download', $this->workgroup))->assertOk();
        $this->actingAs($this->outsider)->get(route('final.download', $this->workgroup))->assertForbidden();
    }

    public function test_lecturer_sees_final_submissions_in_the_plagiarism_checker(): void
    {
        $report = Report::create([
            'workgroup_id' => $this->workgroup->id,
            'generated_by' => $this->leader->id,
            'title' => 'Alpha final report',
            'file_path' => 'reports/alpha.pdf',
        ]);
        $this->workgroup->update(['final_report_id' => $report->id, 'finalized_at' => now()]);

        $this->actingAs($this->lecturer)
            ->get(route('lecturer.plagiarism.checker'))
            ->assertOk()
            ->assertSee('Final submissions')
            ->assertSee('Alpha final report')
            ->assertSee('Check similarity');
    }

    // ----- dashboard, history -----

    public function test_a_student_who_leads_a_workgroup_sees_the_leader_dashboard_and_nav_link(): void
    {
        $this->actingAs($this->leader)
            ->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('Group Performance')
            ->assertSee('Manage Group');

        $this->actingAs($this->member)
            ->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('My Tasks')
            ->assertDontSee('Manage Group');
    }

    public function test_history_page_lists_task_events(): void
    {
        $this->actingAs($this->leader)
            ->post(route('workgroups.tasks.store', $this->workgroup), [
                'title' => 'Notify me',
                'status' => 'pending',
                'assigned_to' => $this->member->id,
            ]);

        $this->actingAs($this->member)
            ->get(route('history'))
            ->assertOk()
            ->assertSee('New task: Notify me');
    }

    // ----- deleting a wrong upload, deleting comments, reopening a final file -----

    public function test_uploader_can_delete_own_proof_while_it_waits_for_review(): void
    {
        $submission = $this->submitProof($this->member, $this->memberTask);
        Storage::disk('local')->assertExists($submission->file_path);

        // Only the uploader sees the button.
        $this->actingAs($this->member)->get(route('tasks.show', $this->memberTask))->assertSee('Delete upload');
        $this->actingAs($this->leader)->get(route('tasks.show', $this->memberTask))->assertDontSee('Delete upload');

        // Nobody else can delete it: not the leader, not another student, not the lecturer.
        $this->actingAs($this->leader)->delete(route('submissions.destroy', $submission))->assertForbidden();
        $this->actingAs($this->outsider)->delete(route('submissions.destroy', $submission))->assertForbidden();
        $this->actingAs($this->lecturer)->delete(route('submissions.destroy', $submission))->assertForbidden();
        $this->assertFirestoreHas('task_submissions', ['id' => $submission->id]);

        $this->actingAs($this->member)
            ->delete(route('submissions.destroy', $submission))
            ->assertRedirect(route('tasks.show', $this->memberTask))
            ->assertSessionHas('status', 'Your upload was deleted. You can upload the correct file now.');

        $this->assertFirestoreMissing('task_submissions', ['id' => $submission->id]);
        Storage::disk('local')->assertMissing($submission->file_path);

        // The member can upload the correct file afterwards.
        $this->submitProof($this->member, $this->memberTask);
    }

    public function test_reviewed_or_locked_proof_cannot_be_deleted(): void
    {
        $rejected = $this->submitProof($this->member, $this->memberTask);
        $this->actingAs($this->leader)
            ->post(route('submissions.review', $rejected), ['decision' => 'reject'])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->member)->delete(route('submissions.destroy', $rejected))->assertForbidden();

        $approved = $this->submitProof($this->member, $this->memberTask);
        $this->approve($this->leader, $approved);
        $this->actingAs($this->member)->delete(route('submissions.destroy', $approved))->assertForbidden();

        $waiting = $this->submitProof($this->leader, $this->leaderTask);
        $this->workgroup->update(['finalized_at' => now()]);
        $this->actingAs($this->leader)->delete(route('submissions.destroy', $waiting))->assertForbidden();

        $this->assertFirestoreCount('task_submissions', 3);
    }

    public function test_people_can_delete_only_their_own_comments(): void
    {
        $this->actingAs($this->member)->post(route('tasks.comments.store', $this->memberTask), ['body' => 'Member note']);
        $this->actingAs($this->lecturer)->post(route('tasks.comments.store', $this->memberTask), ['body' => 'Lecturer note']);

        $memberComment = TaskComment::forTask($this->memberTask->id)->firstWhere('body', 'Member note');
        $lecturerComment = TaskComment::forTask($this->memberTask->id)->firstWhere('body', 'Lecturer note');

        $this->actingAs($this->leader)->delete(route('tasks.comments.destroy', $memberComment))->assertForbidden();
        $this->actingAs($this->outsider)->delete(route('tasks.comments.destroy', $memberComment))->assertForbidden();
        $this->actingAs($this->lecturer)->delete(route('tasks.comments.destroy', $memberComment))->assertForbidden();
        $this->actingAs($this->member)->delete(route('tasks.comments.destroy', $lecturerComment))->assertForbidden();

        $this->actingAs($this->member)
            ->delete(route('tasks.comments.destroy', $memberComment))
            ->assertRedirect(route('tasks.show', $this->memberTask).'#comments')
            ->assertSessionHas('status', 'Your comment was deleted.');

        $this->actingAs($this->lecturer)->delete(route('tasks.comments.destroy', $lecturerComment))->assertRedirect();

        $this->assertFirestoreCount('task_comments', 0);
    }

    public function test_only_the_owning_lecturer_can_reopen_a_final_file(): void
    {
        $report = Report::create([
            'workgroup_id' => $this->workgroup->id,
            'generated_by' => $this->leader->id,
            'title' => 'Wrong final report',
            'file_path' => 'reports/wrong.pdf',
        ]);
        $this->workgroup->update(['final_report_id' => $report->id, 'finalized_at' => now()]);

        $this->actingAs($this->lecturer)->get(route('lecturer.plagiarism.checker'))->assertSee('Reopen');

        $otherLecturer = User::factory()->create(['role' => 'lecturer']);
        $this->actingAs($otherLecturer)->post(route('lecturer.workgroups.reopen', $this->workgroup))->assertForbidden();
        $this->actingAs($this->leader)->post(route('lecturer.workgroups.reopen', $this->workgroup))->assertForbidden();
        $this->assertTrue($this->workgroup->fresh()->isFinalized());

        $this->actingAs($this->lecturer)
            ->post(route('lecturer.workgroups.reopen', $this->workgroup))
            ->assertRedirect(route('lecturer.plagiarism.checker').'#final-submissions')
            ->assertSessionHas('status', 'Alpha Team was reopened. The team leader can upload the correct PDF now.');

        $workgroup = $this->workgroup->fresh();
        $this->assertFalse($workgroup->isFinalized());
        $this->assertNull($workgroup->final_report_id);
        // The old PDF is kept, nothing is deleted.
        $this->assertDatabaseHas('reports', ['id' => $report->id]);

        // The team leader sees the upload form again; reopening twice is not allowed.
        $this->actingAs($this->leader)->get(route('workgroups.tasks.index', $this->workgroup))->assertSee('Submit final file');
        $this->actingAs($this->lecturer)->post(route('lecturer.workgroups.reopen', $this->workgroup))->assertForbidden();
    }
}
