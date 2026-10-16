<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_registration_starts_as_a_team_member_even_if_a_team_leader_role_is_submitted(): void
    {
        $response = $this->post('/register', [
            'name' => 'New Member',
            'email' => 'new.member@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institution' => 'EduTrack University',
            'course' => 'Computer Science',
            'account_type' => 'student',
            'student_role' => 'team_leader',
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
            'account_type' => 'student',
        ])->assertRedirect('/register')->assertSessionHasErrors('email');
    }

    public function test_public_registration_ignores_submitted_roles_and_creates_a_member(): void
    {
        $this->post('/register', [
            'name' => 'Student Role Override',
            'email' => 'role.override@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institution' => 'EduTrack University',
            'course' => 'Computer Science',
            'account_type' => 'student',
            'role' => 'admin',
            'student_role' => 'team_leader',
        ])->assertRedirect(route('student-dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'role.override@example.com',
            'role' => 'team_member',
        ]);
    }

    public function test_lecturer_registration_creates_a_lecturer_account(): void
    {
        $this->post('/register', [
            'name' => 'New Lecturer',
            'email' => 'new.lecturer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institution' => 'EduTrack University',
            'course' => 'Computer Science',
            'account_type' => 'lecturer',
        ])->assertRedirect(route('lecturer.dashboard'));

        $this->assertDatabaseHas('users', [
            'email' => 'new.lecturer@example.com',
            'role' => 'lecturer',
        ]);
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'password' => 'password123',
            'role' => 'team_leader',
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
            'account_type' => 'student',
        ])->assertRedirect(route('student-dashboard'));

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_signup_and_login_use_the_simple_student_account_label(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('<span>Student</span>', false)
            ->assertDontSee('Team Leader status')
            ->assertDontSee('name="student_role"', false);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Student')
            ->assertDontSee('Team Leader');
    }

    public function test_database_seeder_does_not_insert_demo_data_into_sql(): void
    {
        $this->artisan('db:seed')->assertExitCode(Command::SUCCESS);
        $this->artisan('db:seed')->assertExitCode(Command::SUCCESS);

        $this->assertSame(0, User::count());
    }
}
