<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_protected_routes(): void
    {
        $this->get('/tasks')->assertRedirect(route('login'));
        $this->post('/workgroups/1/tasks')->assertRedirect(route('login'));
        $this->get('/reports/create')->assertRedirect(route('login'));
        $this->post('/plagiarism/check')->assertRedirect(route('login'));
        $this->get('/admin/system-data')->assertRedirect(route('login'));
    }

    public function test_team_members_and_team_leaders_can_manage_personal_tasks(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->get('/tasks')
            ->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'team_leader']))
            ->get('/tasks')
            ->assertOk();

        foreach (['lecturer', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/tasks')
                ->assertForbidden();
        }
    }

    public function test_only_lecturer_and_admin_can_generate_reports(): void
    {
        foreach (['team_member', 'team_leader'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/reports/create')
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'lecturer']))
            ->get('/reports/create')
            ->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/reports/create')
            ->assertForbidden();
    }

    public function test_access_denied_message_is_returned_for_wrong_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->get('/reports/create')
            ->assertForbidden()
            ->assertSee('Access denied.');
    }

    public function test_dashboard_actions_match_the_authenticated_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->get('/student-dashboard')
            ->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'team_leader']))
            ->get('/student-dashboard')
            ->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'lecturer']))
            ->get('/student-dashboard')
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/student-dashboard')
            ->assertForbidden();
    }

    public function test_only_lecturer_and_admin_can_detect_plagiarism(): void
    {
        foreach (['team_member', 'team_leader'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->post('/plagiarism/check')
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'lecturer']))
            ->postJson('/plagiarism/check')
            ->assertStatus(422);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post('/plagiarism/check')
            ->assertForbidden();
    }

    public function test_only_admin_can_manage_system_data(): void
    {
        foreach (['team_member', 'team_leader', 'lecturer'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/admin/system-data')
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get('/admin/system-data')
            ->assertOk();
    }

    public function test_only_team_leader_can_manage_workgroup_tasks(): void
    {
        $workgroup = Workgroup::create([
            'subject_id' => Subject::create(['code' => 'CS101', 'name' => 'Computer Science'])->id,
            'name' => 'Team Alpha',
        ]);

        foreach (['team_member', 'lecturer', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->postJson(route('workgroups.tasks.store', $workgroup))
                ->assertForbidden();
        }

        $this->actingAs(User::factory()->create(['role' => 'team_leader']))
            ->postJson(route('workgroups.tasks.store', $workgroup))
            ->assertStatus(422);
    }
}