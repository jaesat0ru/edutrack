<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Subject;
use App\Models\Task;
use App\Models\Workgroup;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_a_team_member_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'New Member',
            'email' => 'new.member@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institution' => 'EduTrack University',
            'course' => 'Computer Science',
            'role' => 'team_member',
        ]);

        $response->assertRedirect(route('student-dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'new.member@example.com',
            'role' => 'team_member',
        ]);
        $this->assertTrue(Hash::check('password123', User::where('email', 'new.member@example.com')->value('password')));
    }

    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $this->from('/register')->post('/register', [
            'name' => 'Duplicate',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institution' => 'EduTrack University',
            'course' => 'Computer Science',
            'role' => 'team_member',
        ])->assertRedirect('/register')->assertSessionHasErrors('email');
    }

    public function test_public_registration_cannot_assign_a_privileged_role(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'Unauthorized Admin',
            'email' => 'unauthorized.admin@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institution' => 'EduTrack University',
            'course' => 'Computer Science',
            'role' => 'admin',
        ])->assertRedirect('/register')->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'unauthorized.admin@example.com']);
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('student-dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_development_seeder_can_be_run_twice_without_duplicates(): void
    {
        $this->artisan('db:seed')->assertExitCode(Command::SUCCESS);
        $this->artisan('db:seed')->assertExitCode(Command::SUCCESS);

        $this->assertSame(4, User::count());
        $this->assertSame(1, Subject::count());
        $this->assertSame(1, Workgroup::count());
        $this->assertSame(1, Task::count());
        $this->assertDatabaseHas('workgroup_user', [
            'user_id' => User::where('email', 'member@edutrack.test')->value('id'),
        ]);
    }
}