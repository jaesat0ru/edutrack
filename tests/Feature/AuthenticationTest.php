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

        $response->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Account created! Please log in with your email and password.');
        $this->assertGuest();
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
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'role.override@example.com',
            'role' => 'team_member',
        ]);
    }

    public function test_sign_up_never_creates_a_lecturer_even_if_lecturer_is_submitted(): void
    {
        // Lecturer accounts are created by the admin only (+ Add user).
        $this->post('/register', [
            'name' => 'Pretend Lecturer',
            'email' => 'pretend.lecturer@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institution' => 'EduTrack University',
            'course' => 'Computer Science',
            'account_type' => 'lecturer',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', [
            'email' => 'pretend.lecturer@example.com',
            'role' => 'team_member',
        ]);
        $this->assertDatabaseMissing('users', ['role' => 'lecturer']);

        // The new account cannot open lecturer pages.
        $this->actingAs(User::where('email', 'pretend.lecturer@example.com')->firstOrFail())->get(route('lecturer.dashboard'))->assertForbidden();
    }

    public function test_sign_up_works_without_choosing_an_account_type(): void
    {
        $this->post('/register', [
            'name' => 'Plain Student',
            'email' => 'plain.student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institution' => 'EduTrack University',
            'course' => 'Computer Science',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseHas('users', ['email' => 'plain.student@example.com', 'role' => 'team_member']);
    }

    public function test_after_sign_up_the_student_logs_in_on_the_login_page(): void
    {
        $this->followingRedirects()->post('/register', [
            'name' => 'Ali Student',
            'email' => 'ali.student@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'institution' => 'German-Malaysian Institute',
            'course' => 'Diploma in Software Engineering',
        ])
            ->assertOk()
            // The login page: success message, and the email already filled in.
            ->assertSee('Account created! Please log in with your email and password.')
            ->assertSee('value="ali.student@example.com"', false);

        $this->assertGuest();

        // Logging in with the new account opens the student dashboard.
        $this->post('/login', ['email' => 'ali.student@example.com', 'password' => 'password123'])
            ->assertRedirect(route('student-dashboard'));
        $this->assertAuthenticatedAs(User::where('email', 'ali.student@example.com')->firstOrFail());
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

    public function test_deactivated_user_cannot_log_in_but_active_user_can(): void
    {
        $active = User::factory()->create(['password' => 'password123', 'is_active' => true]);
        $inactive = User::factory()->create(['password' => 'password123', 'is_active' => false]);

        $this->from(route('login'))->post('/login', ['email' => $inactive->email, 'password' => 'password123'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['email' => 'This account has been deactivated. Please contact the administrator.']);
        $this->assertGuest();

        $this->post('/login', ['email' => $active->email, 'password' => 'password123'])
            ->assertRedirect(route('student-dashboard'));
        $this->assertAuthenticatedAs($active);
    }

    public function test_signup_and_login_use_the_simple_student_account_label(): void
    {
        // Sign-up has no "Who are you?" choice any more: it always makes a student account.
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your student account. Lecturer accounts are created by the administrator.')
            ->assertDontSee('name="account_type"', false)
            ->assertDontSee('Who are you?')
            ->assertDontSee('Team Leader status')
            ->assertDontSee('name="student_role"', false);

        // Login has no role choice either: the account's role decides the dashboard.
        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('Who are you?')
            ->assertDontSee('name="account_type"', false)
            ->assertDontSee('Team Leader');
    }

    public function test_database_seeder_does_not_insert_demo_data_into_sql(): void
    {
        $this->artisan('db:seed')->assertExitCode(Command::SUCCESS);
        $this->artisan('db:seed')->assertExitCode(Command::SUCCESS);

        $this->assertSame(0, User::count());
    }
}
