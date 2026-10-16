<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\FirestoreTaskStore;
use App\Services\FirestoreWorkgroupCatalog;
use App\Services\FirestoreWorkgroupStore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Firestore;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class LecturerTaskAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_lecturer_assigns_a_task_and_team_leader_role_is_stored_per_task(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $member = User::factory()->create(['role' => 'team_member', 'name' => 'A Student']);
        $leader = User::factory()->create(['role' => 'team_member', 'name' => 'B Student']);
        $workgroup = $this->workgroupFor($lecturer);
        $workgroup->members()->attach([$member->id, $leader->id]);

        $taskStore = Mockery::mock(FirestoreTaskStore::class);
        $taskStore->shouldReceive('create')
            ->once()
            ->withArgs(function (Workgroup $group, array $task) use ($workgroup, $member, $leader): bool {
                return $group->is($workgroup)
                    && $task['title'] === 'Design database'
                    && $task['assigned_to'][0]['student_id'] === (string) $member->id
                    && $task['assigned_to'][0]['role'] === 'team_member'
                    && $task['assigned_to'][1]['student_id'] === (string) $leader->id
                    && $task['assigned_to'][1]['role'] === 'team_leader'
                    && $task['due_date'] === '2026-11-10T14:30:00+00:00'
                    && $task['task_name'] === 'Design database'
                    && $task['deadline'] === '2026-11-10T14:30:00+00:00'
                    && $task['member_ids'] === [(string) $member->id, (string) $leader->id]
                    && $task['team_leader_id'] === (string) $leader->id
                    && $task['members'][0]['role'] === 'team_member'
                    && $task['members'][1]['role'] === 'team_leader'
                    && $task['status'] === 'pending';
            })
            ->andReturn('firestore-task-id');
        $this->app->instance(FirestoreTaskStore::class, $taskStore);

        $this->actingAs($lecturer)
            ->post(route('lecturer.tasks.store'), [
                'workgroup_id' => $workgroup->id,
                'task_name' => 'Design database',
                'deadline' => '2026-11-10T14:30',
                'member_ids' => [$member->id, $leader->id],
                'team_leader_id' => $leader->id,
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHas('status', 'Task assigned successfully.');

        $this->assertSame('team_member', $leader->fresh()->role);
    }

    public function test_team_leader_must_be_among_the_students_assigned_to_the_task(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $member = User::factory()->create(['role' => 'team_member']);
        $other = User::factory()->create(['role' => 'team_member']);
        $workgroup = $this->workgroupFor($lecturer);
        $workgroup->members()->attach([$member->id, $other->id]);

        $taskStore = Mockery::mock(FirestoreTaskStore::class);
        $taskStore->shouldNotReceive('create');
        $this->app->instance(FirestoreTaskStore::class, $taskStore);

        $this->actingAs($lecturer)
            ->from(route('lecturer.dashboard'))
            ->post(route('lecturer.tasks.store'), [
                'workgroup_id' => $workgroup->id,
                'task_name' => 'Design database',
                'member_ids' => [$member->id],
                'team_leader_id' => $other->id,
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHasErrors('team_leader_id');
    }

    public function test_only_students_in_the_selected_workgroup_can_be_assigned(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $member = User::factory()->create(['role' => 'team_member']);
        $unassignedStudent = User::factory()->create(['role' => 'team_member']);
        $workgroup = $this->workgroupFor($lecturer);
        $workgroup->members()->attach($member->id);

        $taskStore = Mockery::mock(FirestoreTaskStore::class);
        $taskStore->shouldNotReceive('create');
        $this->app->instance(FirestoreTaskStore::class, $taskStore);

        $this->actingAs($lecturer)
            ->from(route('lecturer.dashboard'))
            ->post(route('lecturer.tasks.store'), [
                'workgroup_id' => $workgroup->id,
                'task_name' => 'Design database',
                'member_ids' => [$member->id, $unassignedStudent->id],
                'team_leader_id' => $member->id,
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHasErrors('member_ids');
    }

    public function test_lecturer_dashboard_lists_only_the_lecturers_subjects_and_the_group_page_lists_its_students(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $student = User::factory()->create(['role' => 'team_member', 'name' => 'Searchable Student']);
        $outsider = User::factory()->create(['role' => 'team_member', 'name' => 'Other Group Student']);
        $workgroup = $this->workgroupFor($lecturer);
        $workgroup->subject->update(['code' => 'CS101']);
        $workgroup->members()->attach($student->id);
        $otherLecturersGroup = $this->workgroupFor(User::factory()->create(['role' => 'lecturer']));
        $otherLecturersGroup->members()->attach($outsider->id);
        $futureSubjectWorkgroup = $this->workgroupFor($lecturer);
        $futureSubjectWorkgroup->update(['name' => 'Future Subject Group']);
        $futureSubjectWorkgroup->subject->update(['code' => 'NEW-JMN7TQ0FPHCH']);
        Subject::create(['code' => 'FYP02', 'name' => 'Final Year Project']);
        // The dashboard reads MySQL only; Firestore must not decide which groups are shown.
        $catalog = Mockery::mock(FirestoreWorkgroupCatalog::class);
        $catalog->shouldReceive('existingInFirestore')
            ->never();
        $this->app->instance(FirestoreWorkgroupCatalog::class, $catalog);

        // Step 1: the dashboard lists subjects only, no group names and no task/workgroup forms.
        $this->actingAs($lecturer)
            ->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee('CS101')
            ->assertSee('NEW-JMN7TQ0FPHCH')
            ->assertSee('Search subjects')
            ->assertSee(route('lecturer.subjects.show', $workgroup->subject), false)
            ->assertDontSee('FYP02')
            ->assertDontSee($otherLecturersGroup->subject->code)
            ->assertDontSee('Future Subject Group')
            ->assertDontSee('Searchable Student')
            ->assertDontSee('task-workgroup')
            ->assertViewHas('workgroups', fn ($groups): bool => $groups->count() === 2
                && $groups->contains(fn ($group): bool => $group->is($workgroup))
                && $groups->contains(fn ($group): bool => $group->is($futureSubjectWorkgroup)))
            ->assertViewHas('subjectCards', fn ($cards): bool => $cards->count() === 2
                && $cards->contains(fn ($card): bool => $card['subject']->code === 'CS101')
                && $cards->contains(fn ($card): bool => $card['subject']->code === 'NEW-JMN7TQ0FPHCH'));

        // Step 4: "+ Add Task" on the group page offers only this group's students.
        $this->actingAs($lecturer)
            ->get(route('lecturer.workgroups.monitor', $workgroup))
            ->assertOk()
            ->assertSee('+ Add Task')
            ->assertSee('Task name')
            ->assertSee('Searchable Student')
            ->assertDontSee('Other Group Student');
    }

    public function test_lecturer_dashboard_and_plagiarism_checker_load_when_firestore_is_unavailable(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $workgroup = $this->workgroupFor($lecturer);

        $this->app->bind(Firestore::class, fn () => throw new RuntimeException('Firebase credentials unavailable'));
        Log::spy();

        $this->actingAs($lecturer)
            ->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee($workgroup->subject->code)
            ->assertViewHas('workgroups', fn ($groups): bool => $groups->contains(fn ($group): bool => $group->is($workgroup)));

        $this->get(route('lecturer.plagiarism.checker'))
            ->assertOk()
            ->assertViewHas('workgroups', fn ($groups): bool => $groups->contains(fn ($group): bool => $group->is($workgroup)));

        // The pages read MySQL only, so they never even try Firestore.
        Log::shouldNotHaveReceived('warning');
    }

    public function test_workgroup_is_saved_in_sql_when_firestore_credentials_are_unavailable(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $student = User::factory()->create(['role' => 'team_member']);
        $subject = Subject::create(['code' => 'CS777', 'name' => 'Distributed Systems']);
        $this->app->bind(Firestore::class, fn () => throw new RuntimeException('Firebase credentials unavailable'));
        Log::spy();

        $this->actingAs($lecturer)
            ->post(route('lecturer.workgroups.store'), [
                'name' => 'Research Class',
                'subject_id' => $subject->id,
                'subject_name' => 'Distributed Systems',
                'workgroup_member_ids' => [$student->id],
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHas('status', 'Workgroup created successfully.')
            ->assertSessionHas('warning');

        $workgroup = Workgroup::query()->where('name', 'Research Class')->firstOrFail();
        $this->assertDatabaseHas('workgroup_user', [
            'workgroup_id' => $workgroup->id,
            'user_id' => $student->id,
        ]);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_task_is_saved_in_sql_when_firestore_credentials_are_unavailable(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $member = User::factory()->create(['role' => 'team_member']);
        $workgroup = $this->workgroupFor($lecturer);
        $workgroup->members()->attach($member->id);
        $this->app->bind(Firestore::class, fn () => throw new RuntimeException('Firebase credentials unavailable'));
        Log::spy();

        $this->actingAs($lecturer)
            ->post(route('lecturer.tasks.store'), [
                'workgroup_id' => $workgroup->id,
                'task_name' => 'Design database',
                'member_ids' => [$member->id],
                'team_leader_id' => $member->id,
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHas('status', 'Task assigned successfully.')
            ->assertSessionHas('warning');

        $this->assertDatabaseHas('tasks', [
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $member->id,
            'title' => 'Design database',
        ]);
        Log::shouldHaveReceived('warning')->once();
    }

    public function test_lecturer_can_create_workgroup_with_existing_subject_and_students(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $firstStudent = User::factory()->create(['role' => 'team_member', 'name' => 'First Student']);
        $secondStudent = User::factory()->create(['role' => 'team_member', 'name' => 'Second Student']);
        $subject = Subject::create(['code' => 'CS777', 'name' => 'Distributed Systems']);

        $store = Mockery::mock(FirestoreWorkgroupStore::class);
        $store->shouldReceive('create')
            ->once()
            ->withArgs(function (Workgroup $workgroup, Subject $savedSubject, array $students) use ($lecturer, $subject, $firstStudent, $secondStudent): bool {
                return $workgroup->exists
                    && $workgroup->name === 'Research Class'
                    && (int) $workgroup->lecturer_id === (int) $lecturer->id
                    && $savedSubject->is($subject)
                    && collect($students)->pluck('student_id')->all() === [
                        (string) $firstStudent->id,
                        (string) $secondStudent->id,
                    ];
            });
        $this->app->instance(FirestoreWorkgroupStore::class, $store);

        $this->actingAs($lecturer)
            ->post(route('lecturer.workgroups.store'), [
                'name' => 'Research Class',
                'subject_id' => $subject->id,
                'subject_name' => 'Distributed Systems (CS777)',
                'workgroup_member_ids' => [$firstStudent->id, $secondStudent->id],
            ])
            ->assertRedirect(route('lecturer.dashboard'))
            ->assertSessionHas('status', 'Workgroup created successfully.');

        $workgroup = Workgroup::query()->where('name', 'Research Class')->firstOrFail();
        $this->assertSame($subject->id, $workgroup->subject_id);
        $this->assertSame($lecturer->id, $workgroup->lecturer_id);
        $this->assertDatabaseHas('workgroup_user', [
            'workgroup_id' => $workgroup->id,
            'user_id' => $firstStudent->id,
        ]);
        $this->assertDatabaseHas('workgroup_user', [
            'workgroup_id' => $workgroup->id,
            'user_id' => $secondStudent->id,
        ]);
    }

    public function test_lecturer_can_create_a_new_subject_by_typing_its_name(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $student = User::factory()->create(['role' => 'team_member']);

        $store = Mockery::mock(FirestoreWorkgroupStore::class);
        $store->shouldReceive('create')
            ->once()
            ->withArgs(fn (Workgroup $workgroup, Subject $subject, array $students): bool => (
                $subject->name === 'Human Computer Interaction'
                && str_starts_with($subject->code, 'NEW-')
                && (int) $subject->lecturer_id === (int) $lecturer->id
                && count($students) === 1
                && $students[0]['student_id'] === (string) $student->id
            ));
        $this->app->instance(FirestoreWorkgroupStore::class, $store);

        $this->actingAs($lecturer)
            ->post(route('lecturer.workgroups.store'), [
                'name' => 'HCI Class A',
                'subject_id' => '',
                'subject_name' => 'Human Computer Interaction',
                'workgroup_member_ids' => [$student->id],
            ])
            ->assertRedirect(route('lecturer.dashboard'));

        $subject = Subject::query()->where('name', 'Human Computer Interaction')->firstOrFail();
        $this->assertDatabaseHas('workgroups', [
            'name' => 'HCI Class A',
            'subject_id' => $subject->id,
            'lecturer_id' => $lecturer->id,
        ]);
    }

    private function workgroupFor(User $lecturer): Workgroup
    {
        return Workgroup::create([
            'subject_id' => Subject::create([
                'code' => 'CS'.fake()->unique()->numerify('###'),
                'name' => 'Project Subject',
            ])->id,
            'lecturer_id' => $lecturer->id,
            'name' => 'Project Group',
        ]);
    }
}
