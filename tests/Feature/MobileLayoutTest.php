<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MobileLayoutTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function pagesWithASidebar(): array
    {
        return [
            'lecturer dashboard' => ['lecturer', 'lecturer.dashboard'],
            'lecturer settings layout' => ['lecturer', 'settings'],
            'plagiarism checker' => ['lecturer', 'lecturer.plagiarism.checker'],
            'admin layout' => ['admin', 'admin.dashboard'],
        ];
    }

    #[DataProvider('pagesWithASidebar')]
    public function test_every_page_with_a_sidebar_has_the_phone_menu(string $role, string $route): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route($route))
            ->assertOk()
            ->assertSee('class="mobile-nav-toggle"', false)
            ->assertSee('aria-label="Open menu"', false)
            ->assertSee('css/mobile.css', false)
            ->assertDontSee('class="mobile-tabbar"', false);
    }

    public function test_students_get_the_bottom_bar_instead_of_the_slide_in_menu(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->get(route('student-dashboard'))
            ->assertOk()
            ->assertSee('class="mobile-tabbar"', false)
            ->assertSee('css/mobile.css', false)
            ->assertDontSee('class="mobile-nav-toggle"', false);
    }

    public function test_bottom_bar_marks_the_page_you_are_on(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->get(route('contribution.index'))
            ->assertOk()
            ->assertSee('aria-current="page"', false)
            ->assertSee(route('contribution.index'), false);
    }

    public function test_more_sheet_has_the_rest_of_the_student_pages_and_log_out(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->get(route('student-dashboard'))
            ->assertSee('class="mobile-more"', false)
            ->assertSee('CGPA Planner')
            ->assertSee(route('history'), false)
            ->assertSee(route('settings'), false)
            ->assertSee(route('logout'), false)
            ->assertDontSee('mobile-more__link--group', false);
    }

    public function test_only_a_group_leader_sees_manage_group_in_the_more_sheet(): void
    {
        $leader = User::factory()->create(['role' => 'team_member']);
        Workgroup::create([
            'subject_id' => Subject::create(['code' => 'WAD201', 'name' => 'Web Development'])->id,
            'lecturer_id' => User::factory()->create(['role' => 'lecturer'])->id,
            'team_leader_id' => $leader->id,
            'name' => 'Alpha Team',
        ]);

        $this->actingAs($leader)
            ->get(route('student-dashboard'))
            ->assertSee('mobile-more__link--group', false)
            ->assertSee('Manage Group');
    }

    public function test_phone_styles_only_apply_to_small_screens(): void
    {
        $css = file_get_contents(public_path('css/mobile.css'));

        $this->assertStringContainsString('@media (max-width: 820px)', $css);
        $this->assertSame(1, substr_count($css, '@media'));
        $this->assertStringContainsString("display: none;\n}", str_replace("\r\n", "\n", substr($css, 0, strpos($css, '@media'))));
    }

    public function test_guest_pages_tell_phones_to_use_the_phone_layout(): void
    {
        foreach ([route('login'), route('register'), route('password.request'), route('password.reset', 'token')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<meta name="viewport" content="width=device-width, initial-scale=1.0">', false)
                ->assertSee('css/login-mobile.css', false);
        }
    }

    public function test_login_photo_banner_only_applies_to_small_screens(): void
    {
        $css = file_get_contents(public_path('css/login-mobile.css'));

        $this->assertSame(0, strpos(ltrim(substr($css, strpos($css, '*/') + 2)), '@media (max-width: 900px)'));
        $this->assertSame(1, substr_count($css, '@media'));
    }

    public function test_the_browser_tab_icon_is_a_real_icon_file(): void
    {
        $icon = file_get_contents(public_path('favicon.ico'));

        $this->assertGreaterThan(0, strlen($icon));
        $this->assertSame("\x00\x00\x01\x00", substr($icon, 0, 4));
    }
}
