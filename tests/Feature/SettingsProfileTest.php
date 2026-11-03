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

    public function test_profile_photo_is_saved_as_webp_for_jpg_and_png(): void
    {
        Storage::fake('public');

        foreach (['profile.jpg', 'profile.png'] as $name) {
            $user = User::factory()->create(['role' => 'team_member']);

            $this->actingAs($user)
                ->post(route('settings.profile-photo.update'), [
                    'profile_photo' => UploadedFile::fake()->image($name, 320, 320),
                ])
                ->assertSessionHas('status', 'Profile photo updated.');

            $path = $user->refresh()->profile_photo_path;
            $size = getimagesizefromstring(Storage::disk('public')->get($path));

            $this->assertStringEndsWith('.webp', $path);
            $this->assertSame('image/webp', $size['mime']);
            $this->assertSame([320, 320], [$size[0], $size[1]]);
        }
    }

    public function test_new_profile_photo_replaces_an_old_jpg_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/old.jpg', 'old photo');
        $user = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => 'profile-photos/old.jpg']);

        $this->actingAs($user)
            ->post(route('settings.profile-photo.update'), [
                'profile_photo' => UploadedFile::fake()->image('profile.jpg'),
            ])
            ->assertSessionHas('status', 'Profile photo updated.');

        Storage::disk('public')->assertMissing('profile-photos/old.jpg');
        Storage::disk('public')->assertExists($user->refresh()->profile_photo_path);
    }

    public function test_large_profile_photo_is_shrunk_and_keeps_its_shape(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'team_member']);

        $this->actingAs($user)
            ->post(route('settings.profile-photo.update'), [
                'profile_photo' => UploadedFile::fake()->image('wide.jpg', 1200, 800),
            ])
            ->assertSessionHas('status', 'Profile photo updated.');

        $size = getimagesizefromstring(Storage::disk('public')->get($user->refresh()->profile_photo_path));

        $this->assertSame([400, 267], [$size[0], $size[1]]);
    }

    public function test_transparent_png_stays_transparent(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'team_member']);

        $image = imagecreatetruecolor(600, 600);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        ob_start();
        imagepng($image);
        $png = ob_get_clean();

        $this->actingAs($user)
            ->post(route('settings.profile-photo.update'), [
                'profile_photo' => UploadedFile::fake()->createWithContent('clear.png', $png),
            ])
            ->assertSessionHas('status', 'Profile photo updated.');

        $saved = imagecreatefromstring(Storage::disk('public')->get($user->refresh()->profile_photo_path));

        $this->assertGreaterThan(100, (imagecolorat($saved, 200, 200) >> 24) & 0x7F);
    }

    public function test_broken_or_oversized_photos_show_an_error_and_keep_the_old_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/old.jpg', 'old photo');
        $user = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => 'profile-photos/old.jpg']);

        foreach ([$this->pngHeader(10, 10), $this->pngHeader(6000, 6000)] as $content) {
            $this->actingAs($user)
                ->post(route('settings.profile-photo.update'), [
                    'profile_photo' => UploadedFile::fake()->createWithContent('photo.png', $content),
                ])
                ->assertSessionHasErrors('profile_photo');
        }

        $this->assertSame('profile-photos/old.jpg', $user->refresh()->profile_photo_path);
        $this->assertCount(1, Storage::disk('public')->allFiles());
    }

    public function test_user_can_remove_their_profile_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/mine.webp', 'photo');
        $user = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => 'profile-photos/mine.webp']);

        $this->actingAs($user)
            ->from(route('settings'))
            ->delete(route('settings.profile-photo.destroy'))
            ->assertRedirect(route('settings'))
            ->assertSessionHas('status', 'Profile photo removed.');

        $this->assertNull($user->refresh()->profile_photo_path);
        Storage::disk('public')->assertMissing('profile-photos/mine.webp');
    }

    public function test_removing_my_photo_leaves_other_users_photos_alone(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('profile-photos/mine.webp', 'photo');
        Storage::disk('public')->put('profile-photos/theirs.webp', 'photo');
        $user = User::factory()->create(['role' => 'lecturer', 'profile_photo_path' => 'profile-photos/mine.webp']);
        $other = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => 'profile-photos/theirs.webp']);

        $this->actingAs($user)->delete(route('settings.profile-photo.destroy'));

        $this->assertSame('profile-photos/theirs.webp', $other->refresh()->profile_photo_path);
        Storage::disk('public')->assertExists('profile-photos/theirs.webp');
    }

    public function test_removing_a_photo_when_there_is_none_changes_nothing(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => null]);

        $this->actingAs($user)
            ->delete(route('settings.profile-photo.destroy'))
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertNull($user->refresh()->profile_photo_path);
    }

    public function test_remove_photo_button_only_shows_when_there_is_a_photo(): void
    {
        $withPhoto = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => 'profile-photos/mine.webp']);
        $withoutPhoto = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => null]);

        $this->actingAs($withPhoto)->get(route('settings'))->assertSee('Remove photo');
        $this->actingAs($withoutPhoto)->get(route('settings'))->assertDontSee('Remove photo');
    }

    public function test_guests_and_admins_cannot_remove_a_profile_photo(): void
    {
        $this->delete(route('settings.profile-photo.destroy'))->assertRedirect(route('login'));

        $admin = User::factory()->create(['role' => 'admin', 'profile_photo_path' => 'profile-photos/admin.webp']);

        $this->actingAs($admin)->delete(route('settings.profile-photo.destroy'))->assertForbidden();
        $this->assertSame('profile-photos/admin.webp', $admin->refresh()->profile_photo_path);
    }

    /** A PNG with a valid header but no picture data. */
    private function pngHeader(int $width, int $height): string
    {
        $header = 'IHDR'.pack('NNCCCCC', $width, $height, 8, 6, 0, 0, 0);

        return "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));
    }
}
