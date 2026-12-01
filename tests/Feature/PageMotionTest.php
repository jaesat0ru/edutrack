<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PageMotionTest extends TestCase
{
    private const GSAP_FILES = ['js/vendor/gsap.min.js', 'js/vendor/ScrollTrigger.min.js'];

    private const SMOOTH_SCROLL_FILE = 'js/vendor/lenis.min.js';

    /**
     * full  = students: word-by-word titles, card animations, smooth scroll
     * light = lecturers: quick card animations only
     * hover = admin: hover shadow only, no GSAP
     *
     * @return array<string, array{string, string, string}>
     */
    public static function animatedPages(): array
    {
        return [
            'student layout' => ['team_member', 'student-dashboard', 'full'],
            'lecturer dashboard' => ['lecturer', 'lecturer.dashboard', 'light'],
            'lecturer settings layout' => ['lecturer', 'settings', 'light'],
            'plagiarism checker' => ['lecturer', 'lecturer.plagiarism.checker', 'light'],
            'admin layout' => ['admin', 'admin.dashboard', 'hover'],
        ];
    }

    #[DataProvider('animatedPages')]
    public function test_each_role_gets_its_own_motion_level(string $role, string $route, string $level): void
    {
        $response = $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route($route))
            ->assertOk()
            ->assertSee('<html lang="en" data-motion="'.$level.'">', false)
            ->assertSee('prefers-reduced-motion: reduce', false)
            ->assertSee('css/edutrack-motion.css', false)
            ->assertSee('js/edutrack-motion.js', false);

        foreach (self::GSAP_FILES as $file) {
            $level === 'hover' ? $response->assertDontSee($file, false) : $response->assertSee($file, false);
        }

        $level === 'full'
            ? $response->assertSee(self::SMOOTH_SCROLL_FILE, false)
            : $response->assertDontSee(self::SMOOTH_SCROLL_FILE, false);

        // GSAP must load before the script that uses it.
        if ($level !== 'hover') {
            $html = $response->getContent();
            $this->assertLessThan(
                strpos($html, 'js/edutrack-motion.js'),
                strpos($html, 'js/vendor/ScrollTrigger.min.js'),
            );
        }
    }

    public function test_motion_files_are_served_locally_not_from_a_cdn(): void
    {
        foreach ([...self::GSAP_FILES, self::SMOOTH_SCROLL_FILE, 'js/edutrack-motion.js', 'css/edutrack-motion.css'] as $file) {
            $this->assertFileExists(public_path($file));
        }

        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->get(route('student-dashboard'))
            ->assertDontSee('cdn.jsdelivr.net', false)
            ->assertDontSee('unpkg.com', false);
    }

    public function test_script_keeps_word_by_word_titles_and_smooth_scroll_for_students_only(): void
    {
        $script = file_get_contents(public_path('js/edutrack-motion.js'));

        $this->assertStringContainsString("var isFull = level === 'full';", $script);
        $this->assertStringContainsString('if (isFull && window.Lenis)', $script);
        $this->assertStringContainsString("if (level === 'hover')", $script);
        // Lecturer pages scroll inside .main-content on a computer, so the scroll animations watch that box.
        $this->assertStringContainsString('ScrollTrigger.defaults({ scroller: scroller })', $script);
    }

    public function test_titles_are_only_hidden_before_animating_on_student_pages(): void
    {
        $css = file_get_contents(public_path('css/edutrack-motion.css'));

        $this->assertStringContainsString('html.et-motion[data-motion="full"]:not(.et-motion-ready) :is(.page-title', $css);
        $this->assertStringContainsString(':is([data-motion="full"], [data-motion="light"]):not(.et-motion-ready) :is(.card', $css);
        $this->assertStringNotContainsString('data-motion="hover"', $css);
    }
}
