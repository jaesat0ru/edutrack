<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use Database\Seeders\GmiSubjectsSeeder;
use Database\Seeders\MalaysianUsersSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class GmiSubjectsSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedLocally(): void
    {
        $this->app->detectEnvironment(fn () => 'local');
        User::factory()->create(['email' => 'lecturer@edutrack.test', 'role' => 'lecturer', 'name' => 'Sir Firdaus']);
        $this->seed(MalaysianUsersSeeder::class);
        $this->seed(GmiSubjectsSeeder::class);
    }

    public function test_it_adds_twenty_one_subjects_with_gmi_style_codes(): void
    {
        $this->seedLocally();

        $subjects = Subject::query()->get();
        $this->assertCount(21, $subjects);
        $this->assertCount(21, $subjects->pluck('code')->unique());

        foreach ($subjects as $subject) {
            // 3 letters, a space, 4 digits; the last digit is the credit hours.
            $this->assertMatchesRegularExpression('/^[A-Z]{3} \d{4}$/', $subject->code);
            $this->assertSame((int) substr($subject->code, -1), (int) $subject->credits, $subject->code);
        }
    }

    public function test_every_semester_from_one_to_five_has_subjects(): void
    {
        $this->seedLocally();

        $semesters = Subject::query()->get()->pluck('semester')->unique()->sort()->values()->all();
        $this->assertSame(['Sem 1', 'Sem 2', 'Sem 3', 'Sem 4', 'Sem 5'], $semesters);
    }

    public function test_most_subjects_are_three_credit_hours(): void
    {
        $credits = collect(GmiSubjectsSeeder::SUBJECTS)->pluck(2);

        $this->assertSame([2, 3], $credits->unique()->sort()->values()->all());
        $this->assertGreaterThan($credits->filter(fn ($c) => $c === 2)->count(), $credits->filter(fn ($c) => $c === 3)->count());
    }

    public function test_every_lecturer_gets_subjects(): void
    {
        $this->seedLocally();

        foreach (GmiSubjectsSeeder::LECTURERS as $email) {
            $lecturer = User::query()->where('email', $email)->firstOrFail();
            $this->assertGreaterThan(0, Subject::query()->where('lecturer_id', $lecturer->id)->count(), $email);
        }
        $this->assertSame(0, Subject::query()->whereNull('lecturer_id')->count());
    }

    public function test_running_it_again_keeps_existing_subjects_unchanged(): void
    {
        $this->seedLocally();

        $subject = Subject::query()->where('code', 'SPG 1013')->firstOrFail();
        $subject->update(['name' => 'Programming 1']);

        $this->seed(GmiSubjectsSeeder::class);

        $this->assertSame(21, Subject::count());
        $this->assertSame('Programming 1', $subject->fresh()->name);
    }

    public function test_a_missing_lecturer_leaves_the_subject_unassigned(): void
    {
        $this->app->detectEnvironment(fn () => 'local');

        $this->seed(GmiSubjectsSeeder::class);

        $this->assertSame(21, Subject::count());
        $this->assertSame(21, Subject::query()->whereNull('lecturer_id')->count());
    }

    public function test_it_refuses_to_run_outside_the_local_environment(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $this->expectException(RuntimeException::class);
        $this->app->make(GmiSubjectsSeeder::class)->run();
    }
}
