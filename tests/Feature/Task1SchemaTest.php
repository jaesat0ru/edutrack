<?php

namespace Tests\Feature;

use App\Models\PlagiarismCheck;
use App\Models\ProgressTrend;
use App\Models\Report;
use App\Models\Subject;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Task1SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_one_tables_and_relationship_columns_exist(): void
    {
        foreach ([
            'users',
            'subjects',
            'workgroups',
            'tasks',
            'reports',
            'plagiarism_checks',
            'progress_trends',
            'workgroup_user',
        ] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: {$table}");
        }

        foreach ([
            'users' => ['institution', 'course', 'role'],
            'workgroups' => ['subject_id', 'lecturer_id', 'team_leader_id'],
            'tasks' => ['workgroup_id', 'assigned_to', 'actual_hours', 'completion_percentage', 'contribution_score'],
            'reports' => ['workgroup_id', 'generated_by'],
            'plagiarism_checks' => ['report_id'],
            'progress_trends' => ['workgroup_id'],
            'workgroup_user' => ['workgroup_id', 'user_id'],
        ] as $table => $columns) {
            foreach ($columns as $column) {
                $this->assertTrue(
                    Schema::hasColumn($table, $column),
                    "Missing column {$table}.{$column}"
                );
            }
        }
    }

    public function test_task_one_model_relationships_resolve(): void
    {
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $teamLeader = User::factory()->create(['role' => 'team_leader']);
        $member = User::factory()->create(['role' => 'team_member']);
        $subject = Subject::create([
            'code' => 'CS101',
            'name' => 'Computer Science',
            'description' => 'Introductory subject',
        ]);
        $workgroup = Workgroup::create([
            'subject_id' => $subject->id,
            'lecturer_id' => $lecturer->id,
            'team_leader_id' => $teamLeader->id,
            'name' => 'Team Alpha',
        ]);
        $workgroup->members()->attach($member);
        $task = Task::create([
            'workgroup_id' => $workgroup->id,
            'assigned_to' => $member->id,
            'title' => 'Design database',
            'description' => 'Create the initial schema',
            'status' => 'pending',
        ]);
        $report = Report::create([
            'workgroup_id' => $workgroup->id,
            'generated_by' => $lecturer->id,
            'title' => 'Progress report',
            'file_path' => 'reports/progress.pdf',
        ]);
        $check = PlagiarismCheck::create([
            'report_id' => $report->id,
            'similarity_score' => 12.50,
            'status' => 'completed',
            'details' => ['matches' => 2],
        ]);
        $trend = ProgressTrend::create([
            'workgroup_id' => $workgroup->id,
            'completion_percentage' => 50,
            'recorded_at' => '2026-08-24',
        ]);

        $this->assertTrue($subject->workgroups->contains('id', $workgroup->id));
        $this->assertTrue($workgroup->subject->is($subject));
        $this->assertTrue($workgroup->lecturer->is($lecturer));
        $this->assertTrue($workgroup->teamLeader->is($teamLeader));
        $this->assertTrue($workgroup->members->contains('id', $member->id));
        $this->assertTrue($workgroup->tasks->contains(fn ($t) => $t->is($task)));
        $this->assertTrue($workgroup->reports->contains('id', $report->id));
        $this->assertTrue($workgroup->progressTrends->contains('id', $trend->id));
        $this->assertTrue($task->assignee->is($member));
        $this->assertTrue($report->generator->is($lecturer));
        $this->assertTrue($report->plagiarismCheck->is($check));
        $this->assertTrue($check->report->is($report));
        $this->assertTrue($trend->workgroup->is($workgroup));
    }
}