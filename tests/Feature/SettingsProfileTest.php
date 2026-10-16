<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SettingsProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_and_lecturers_can_open_the_shared_settings_page(): void
    {
        foreach (['team_member', 'lecturer'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $response = $this->actingAs($user)->get(route('settings'));

            $response->assertOk()
                ->assertSee('Profile')
                ->assertSee('Institution')
                ->assertSee('New password')
                ->assertSee('Profile Picture');

            if ($role === 'lecturer') {
                $response
                    ->assertSee('Lecturer navigation')
                    ->assertSee(route('lecturer.dashboard'), false)
                    ->assertSee(route('lecturer.plagiarism.checker'), false)
                    ->assertDontSee('CGPA Planner')
                    ->assertDontSee(route('contribution.index'), false);
            }
        }
    }

    public function test_student_and_lecturer_can_update_profile_and_password(): void
    {
        foreach (['team_member', 'lecturer'] as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->actingAs($user)
                ->put(route('settings.profile.update'), [
                    'name' => 'Updated '.$role,
                    'email' => $user->email,
                    'institution' => 'EduTrack Institute',
                    'course' => 'Information Technology',
                    'password' => 'NewSecurePassword123',
                    'password_confirmation' => 'NewSecurePassword123',
                ])
                ->assertRedirect()
                ->assertSessionHas('status', 'Profile updated successfully.');

            $user->refresh();
            $this->assertSame('Updated '.$role, $user->name);
            $this->assertSame('EduTrack Institute', $user->institution);
            $this->assertSame('Information Technology', $user->course);
            $this->assertTrue(Hash::check('NewSecurePassword123', $user->password));
        }
    }

    public function test_user_can_upload_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'lecturer']);

        $this->actingAs($user)
            ->post(route('settings.profile-photo.update'), [
                'profile_photo' => UploadedFile::fake()->image('profile.png'),
            ])
            ->assertRedirect()
            ->assertSessionHas('status', 'Profile photo updated.');

        $user->refresh();
        $this->assertNotNull($user->profile_photo_path);
        Storage::disk('public')->assertExists($user->profile_photo_path);
    }
}
