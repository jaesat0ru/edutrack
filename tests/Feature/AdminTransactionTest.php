<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_workgroup_update_rolls_back_when_membership_write_fails(): void
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());

        $admin = User::factory()->create(['role' => 'admin']);
        $leader = User::factory()->create(['role' => 'team_leader', 'name' => 'Team Leader']);
        $member = User::factory()->create(['role' => 'team_member', 'name' => 'Team Member']);
        $subject = Subject::create(['code' => 'TX901', 'name' => 'Transaction Tests']);
        $class = \App\Models\CourseClass::create(['subject_id' => $subject->id, 'name' => 'TX 1']);
        $class->students()->attach([$leader->id, $member->id], ['subject_id' => $subject->id]);
        $workgroup = Workgroup::create([
            'subject_id' => $subject->id,
            'course_class_id' => $class->id,
            'team_leader_id' => $leader->id,
            'name' => 'Original group name',
        ]);
        $workgroup->members()->sync([$leader->id]);

        DB::unprepared(sprintf(
            'CREATE TRIGGER reject_workgroup_member BEFORE INSERT ON workgroup_user WHEN NEW.user_id = %d BEGIN SELECT RAISE(ABORT, \'simulated database failure\'); END',
            $member->id,
        ));

        $this->actingAs($admin)
            ->put(route('admin.workgroups.update', $workgroup), [
                'subject_id' => $subject->id,
                'course_class_id' => $class->id,
                'name' => 'Updated group name',
                'team_leader_id' => $leader->id,
                'member_names' => $member->name,
            ])
            ->assertInternalServerError();

        $this->assertDatabaseHas('workgroups', [
            'id' => $workgroup->id,
            'name' => 'Original group name',
        ]);
        $this->assertDatabaseMissing('workgroup_user', [
            'workgroup_id' => $workgroup->id,
            'user_id' => $member->id,
        ]);
    }
}
