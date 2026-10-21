<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SystemDataController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilePhotoAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_top_bar_shows_the_uploaded_photo(): void
    {
        $student = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => 'profile-photos/nature.jpg']);

        $this->actingAs($student)->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee(asset('storage/'.'profile-photos/nature.jpg'), false);
    }

    public function test_photo_links_follow_the_address_the_site_is_opened_on(): void
    {
        // APP_URL can say "localhost" while the site runs on 127.0.0.1:8000; photos must still load.
        $student = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => 'profile-photos/nature.jpg']);

        $this->actingAs($student)->get('http://127.0.0.1:8000/student-dashboard')
            ->assertOk()
            ->assertSee('src="http://127.0.0.1:8000/storage/profile-photos/nature.jpg"', false);
    }

    public function test_student_without_a_photo_keeps_the_grey_icon(): void
    {
        $student = User::factory()->create(['role' => 'team_member', 'profile_photo_path' => null]);

        $this->actingAs($student)->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('<svg viewBox="0 0 100 100" class="topbar__avatar">', false);
    }

    public function test_lecturer_top_bar_shows_the_uploaded_photo_or_the_first_letter(): void
    {
        $withPhoto = User::factory()->create(['role' => 'lecturer', 'profile_photo_path' => 'profile-photos/lecturer.png']);
        $withoutPhoto = User::factory()->create(['role' => 'lecturer', 'name' => 'Siti', 'profile_photo_path' => null]);

        $this->actingAs($withPhoto)->get(route('lecturer.dashboard'))
            ->assertOk()
            ->assertSee(asset('storage/'.'profile-photos/lecturer.png'), false);

        $this->actingAs($withPhoto)->get(route('settings'))
            ->assertOk()
            ->assertSee('<img src="'.asset('storage/'.'profile-photos/lecturer.png').'" alt="" class="user-avatar"', false);

        $this->actingAs($withoutPhoto)->get(route('lecturer.dashboard'))
            ->assertSee('<span class="user-avatar" aria-hidden="true">S</span>', false);
    }

    public function test_login_activity_lists_only_my_own_sign_ins_and_failed_attempts(): void
    {
        $me = User::factory()->create(['role' => 'team_member', 'email' => 'me@student.gmi.edu.my']);
        $someoneElse = User::factory()->create(['role' => 'team_member', 'email' => 'other@student.gmi.edu.my']);
        $fingerprint = fn (string $email) => hash_hmac('sha256', $email, (string) config('app.key'));

        $file = SystemDataController::securityLogFile(now()->format('Y-m-d'));
        @mkdir(dirname($file), 0775, true);
        @unlink($file); // only the lines below, not logins from earlier tests
        $day = now()->format('Y-m-d');
        file_put_contents($file, implode("\n", [
            "[{$day} 08:00:00] testing.INFO: login_succeeded {\"user_id\":{$me->id}}",
            "[{$day} 08:30:00] testing.NOTICE: login_failed {\"email_fingerprint\":\"{$fingerprint('me@student.gmi.edu.my')}\"}",
            "[{$day} 08:40:00] testing.INFO: login_succeeded {\"user_id\":{$someoneElse->id}}",
            "[{$day} 08:45:00] testing.NOTICE: login_failed {\"email_fingerprint\":\"{$fingerprint('other@student.gmi.edu.my')}\"}",
        ])."\n");

        try {
            $this->actingAs($me)->get(route('settings'))
                ->assertOk()
                ->assertViewHas('loginActivity', fn (array $rows) => count($rows) === 2
                    && $rows[0]['failed'] === true
                    && $rows[1]['failed'] === false)
                ->assertSeeInOrder(['Login activity', 'Failed sign-in (wrong password)', 'Signed in']);
        } finally {
            @unlink($file);
        }
    }

    public function test_login_activity_has_an_empty_message(): void
    {
        $file = SystemDataController::securityLogFile(now()->format('Y-m-d'));
        @unlink($file);

        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->get(route('settings'))
            ->assertOk()
            ->assertSee('No sign-ins recorded in the last 14 days.');
    }

    public function test_data_sharing_explains_who_sees_what_for_each_role(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->get(route('settings'))
            ->assertSee('Data sharing consent')
            ->assertSee('Your team leader')
            ->assertSee('not</strong> your CGPA', false);

        $this->actingAs(User::factory()->create(['role' => 'lecturer']))
            ->get(route('settings'))
            ->assertSee('Other lecturers')
            ->assertDontSee('Your team leader');
    }
}
