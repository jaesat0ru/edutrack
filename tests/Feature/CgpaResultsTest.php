<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\User;
use App\Services\AcademicRiskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CgpaResultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_saves_a_semester_result_and_sees_it_listed(): void
    {
        $student = User::factory()->create(['role' => 'team_member']);

        $this->actingAs($student)
            ->from(route('cgpa-planner'))
            ->post(route('cgpa-planner.results.store'), ['semester' => 3, 'cgpa' => 3.25])
            ->assertRedirect(route('cgpa-planner'))
            ->assertSessionHas('status', 'Semester 3 result saved.');

        $this->assertDatabaseHas('academic_records', ['user_id' => $student->id, 'semester' => 3, 'cgpa' => 3.25]);

        $this->actingAs($student)
            ->get(route('cgpa-planner'))
            ->assertOk()
            ->assertSee('My Semester Results')
            ->assertSee('Semester 3')
            ->assertSee('3.25');
    }

    public function test_saving_the_same_semester_again_updates_it_and_several_semesters_fit_in_one_day(): void
    {
        $student = User::factory()->create(['role' => 'team_member']);

        foreach ([[1, 3.10], [2, 3.30], [2, 3.40]] as [$semester, $cgpa]) {
            $this->actingAs($student)->post(route('cgpa-planner.results.store'), ['semester' => $semester, 'cgpa' => $cgpa]);
        }

        $this->assertSame(2, $student->academicRecords()->count());
        $this->assertDatabaseHas('academic_records', ['user_id' => $student->id, 'semester' => 2, 'cgpa' => 3.40]);
    }

    public function test_invalid_results_show_a_clear_error(): void
    {
        $student = User::factory()->create(['role' => 'team_member']);

        $this->actingAs($student)
            ->from(route('cgpa-planner'))
            ->post(route('cgpa-planner.results.store'), ['semester' => 9, 'cgpa' => 4.5])
            ->assertSessionHasErrors(['semester', 'cgpa']);

        $this->assertSame(0, AcademicRecord::count());
    }

    public function test_students_remove_only_their_own_results_and_lecturers_cannot_add_them(): void
    {
        $student = User::factory()->create(['role' => 'team_member']);
        $other = User::factory()->create(['role' => 'team_member']);
        $lecturer = User::factory()->create(['role' => 'lecturer']);
        $record = $student->academicRecords()->create(['semester' => 1, 'cgpa' => 3.00, 'recorded_at' => today()]);

        $this->actingAs($other)->delete(route('cgpa-planner.results.destroy', $record))->assertForbidden();
        $this->actingAs($lecturer)->post(route('cgpa-planner.results.store'), ['semester' => 1, 'cgpa' => 3])->assertForbidden();

        $this->actingAs($student)
            ->delete(route('cgpa-planner.results.destroy', $record))
            ->assertSessionHas('status', 'Semester 1 result removed.');
        $this->assertDatabaseMissing('academic_records', ['id' => $record->id]);
    }

    public function test_performance_prediction_uses_the_last_two_semesters(): void
    {
        $student = User::factory()->create(['role' => 'team_member']);
        $student->academicRecords()->create(['semester' => 3, 'cgpa' => 3.20, 'recorded_at' => today()]);

        $this->actingAs($student)->get(route('cgpa-planner'))
            ->assertSee('Add at least two semester results to see your trend.');

        $student->academicRecords()->create(['semester' => 4, 'cgpa' => 3.45, 'recorded_at' => today()]);

        $this->actingAs($student)->get(route('cgpa-planner'))
            ->assertSee('Improving')
            ->assertSee('Your CGPA went from 3.20 (Sem 3) to 3.45 (Sem 4).');
    }

    public function test_the_cgpa_goal_is_saved_and_shown_again(): void
    {
        $student = User::factory()->create(['role' => 'team_member']);

        $this->actingAs($student)
            ->post(route('cgpa-planner.goal.update'), ['cgpa_goal' => 3.8])
            ->assertSessionHas('status', 'CGPA goal saved.');

        $this->actingAs($student)->get(route('cgpa-planner'))
            ->assertSee('action="'.route('cgpa-planner.goal.update').'"', false)
            ->assertSee('value="3.80"', false);
    }

    public function test_cgpa_drop_follows_semester_order_not_the_day_it_was_typed(): void
    {
        // Semester 2 was typed in first, Semester 1 later; the drop is still Sem 1 -> Sem 2.
        $records = collect([
            new AcademicRecord(['semester' => 2, 'cgpa' => 3.20, 'recorded_at' => '2026-01-01']),
            new AcademicRecord(['semester' => 1, 'cgpa' => 3.50, 'recorded_at' => '2026-06-01']),
        ]);

        $result = app(AcademicRiskService::class)->assess(collect(), $records);

        $this->assertSame(-0.3, $result['cgpa_change']);
        $this->assertSame('at_risk', $result['level']);
    }
}
