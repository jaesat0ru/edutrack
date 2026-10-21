<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_show_create_update_and_delete_users(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->getJson(route('admin.users.index'))
            ->assertOk()
            ->assertJsonStructure(['users' => ['data', 'current_page', 'per_page', 'total']]);

        $created = $this->actingAs($admin)
            ->postJson(route('admin.users.store'), [
                'name' => 'New Lecturer',
                'email' => 'new-lecturer@example.test',
                'institution' => 'EduTrack University',
                'course' => 'Computing',
                'role' => 'lecturer',
                'password' => 'secure-local-password1',
            ])
            ->assertCreated()
            ->assertJsonPath('user.role', 'lecturer')
            ->assertJsonMissingPath('user.password')
            ->json('user.id');

        $user = User::findOrFail($created);
        $this->assertTrue(Hash::check('secure-local-password1', $user->password));

        $this->getJson(route('admin.users.show', $user))
            ->assertOk()
            ->assertJsonPath('user.email', 'new-lecturer@example.test');

        $this->patchJson(route('admin.users.patch', $user), [
            'name' => 'Updated Lecturer',
            'password' => null,
        ])
            ->assertOk()
            ->assertJsonPath('user.name', 'Updated Lecturer');

        $this->deleteJson(route('admin.users.destroy', $user))
            ->assertNoContent();

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    public function test_user_crud_rejects_invalid_input_and_protects_accounts_with_academic_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $student = User::factory()->create(['role' => 'team_member']);

        $this->actingAs($admin)
            ->postJson(route('admin.users.store'), [
                'name' => '',
                'email' => 'not-an-email',
                'role' => 'superuser',
                'password' => 'short',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'role', 'password']);

        AcademicRecord::create([
            'user_id' => $student->id,
            'cgpa' => 3.25,
            'recorded_at' => '2026-09-30',
        ]);

        $this->deleteJson(route('admin.users.destroy', $student))
            ->assertStatus(409)
            ->assertJsonPath('message', 'Reassign or remove this user’s academic records, reports, tasks, subject assignments, history events, and workgroup responsibilities before deleting the account.');

        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_user_crud_protects_current_and_last_admin_accounts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->patchJson(route('admin.users.patch', $admin), ['role' => 'team_member'])
            ->assertStatus(409);

        $this->deleteJson(route('admin.users.destroy', $admin))
            ->assertStatus(409)
            ->assertJsonPath('message', 'You cannot delete your own account.');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'admin']);
    }

    public function test_user_crud_routes_are_admin_only(): void
    {
        $student = User::factory()->create(['role' => 'team_member']);

        $this->actingAs($student)
            ->getJson(route('admin.users.index'))
            ->assertForbidden()
            ->assertJsonPath('message', 'Access denied.');

        $this->actingAs($student)
            ->postJson(route('admin.users.store'), [])
            ->assertForbidden();
    }
}
