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

        // Membership and name are written in one document update, so a failed write changes nothing.
        $failing = new class extends \Tests\Support\InMemoryWorkgroupRepository {
            public bool $failing = false;

            public function update(int|string $id, array $attributes): ?array
            {
                if (! $this->failing) {
                    return parent::update($id, $attributes);
                }

                throw new \RuntimeException('simulated database failure');
            }
        };
        $this->app->instance(\App\Repositories\WorkgroupRepository::class, $failing);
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

        $failing->failing = true;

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
