<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordRulesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: string}> weak password => the message it gets */
    public static function weakPasswords(): array
    {
        return [
            'no number' => ['password', 'The password field must contain at least one number.'],
            'no letter' => ['12345678', 'The password field must contain at least one letter.'],
            'too short' => ['abc123', 'The password field must be at least 8 characters.'],
        ];
    }

    private function signUp(string $password): \Illuminate\Testing\TestResponse
    {
        return $this->from(route('register'))->post(route('register'), [
            'name' => 'New Student',
            'email' => 'new.student@example.com',
            'password' => $password,
            'password_confirmation' => $password,
            'institution' => 'German-Malaysian Institute',
            'course' => 'Diploma in Software Engineering',
        ]);
    }

    #[DataProvider('weakPasswords')]
    public function test_sign_up_rejects_a_weak_password(string $password, string $message): void
    {
        $this->signUp($password)->assertSessionHasErrors(['password' => $message]);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'new.student@example.com']);
    }

    public function test_sign_up_accepts_a_password_with_a_letter_and_a_number(): void
    {
        $this->signUp('edutrack2026')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('users', ['email' => 'new.student@example.com']);
    }

    public function test_settings_admin_and_reset_use_the_same_rule(): void
    {
        $student = User::factory()->create(['role' => 'team_member']);
        $admin = User::factory()->create(['role' => 'admin']);

        // Settings → New password
        $this->actingAs($student)->from(route('settings'))->put(route('settings.profile.update'), [
            'name' => $student->name, 'email' => $student->email,
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors(['password' => 'The password field must contain at least one number.']);

        // Admin → + Add user, and Edit user
        $this->actingAs($admin)->postJson(route('admin.users.store'), [
            'name' => 'New Lecturer', 'email' => 'lecturer.new@example.com', 'role' => 'lecturer',
            'password' => '12345678', 'institution' => 'GMI', 'course' => null,
        ])->assertStatus(422)->assertJsonPath('errors.password.0', 'The password field must contain at least one letter.');

        $this->actingAs($admin)->putJson(route('admin.users.update', $student), ['password' => 'short1'])
            ->assertStatus(422)->assertJsonValidationErrors('password');

        // Reset password (from "Forgot password?")
        $token = Password::createToken($student);
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $student->email,
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertSessionHasErrors('password');

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $student->email,
            'password' => 'newpassword9', 'password_confirmation' => 'newpassword9',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('newpassword9', $student->fresh()->password));
    }

    public function test_existing_accounts_with_an_old_password_can_still_log_in(): void
    {
        // Like the demo accounts: saved as "password" before the rule existed.
        $lecturer = User::factory()->create(['role' => 'lecturer', 'password' => 'password']);

        $this->post(route('login'), ['email' => $lecturer->email, 'password' => 'password'])
            ->assertRedirect(route('lecturer.dashboard'));

        $this->assertAuthenticatedAs($lecturer);
    }

    public function test_after_sending_a_reset_link_people_are_told_to_check_spam(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $student = User::factory()->create(['role' => 'team_member']);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => $student->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status', "We've sent a reset link to your email. If you don't see it within a few minutes, check your Spam folder. The link works for 60 minutes.");

        \Illuminate\Support\Facades\Notification::assertSentTo($student, \Illuminate\Auth\Notifications\ResetPassword::class);

        $this->get(route('password.request'))->assertSee('check your Spam folder');
    }

    public function test_password_pages_hide_the_browser_eye_so_only_ours_shows(): void
    {
        // Edge adds its own eye inside password fields; with ours that made two overlapping eyes.
        $this->assertStringContainsString('::-ms-reveal', file_get_contents(public_path('css/auth-hints.css')));

        foreach ([route('login'), route('register'), route('password.reset', ['token' => 'abc'])] as $url) {
            $this->get($url)->assertOk()->assertSee('css/auth-hints.css', false);
        }
    }

    public function test_forms_tell_people_the_rule_before_they_type(): void
    {
        $this->get(route('register'))->assertSee('At least 8 characters, with a letter and a number.');
        $reset = $this->get(route('password.reset', ['token' => 'abc']))->assertSee('including a letter and a number');
        // Both password fields have the eye button, like the login and sign-up pages.
        $this->assertSame(2, substr_count($reset->getContent(), 'class="password-toggle"'));
        $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('admin.dashboard'))
            ->assertSee('at least 8 characters with a letter and a number; share it with the user');
    }
}
