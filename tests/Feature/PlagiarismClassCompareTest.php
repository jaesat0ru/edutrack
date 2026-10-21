<?php

namespace Tests\Feature;

use App\Models\CourseClass;
use App\Models\Report;
use App\Models\Subject;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\PlagiarismService;
use App\Services\SimilarityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlagiarismClassCompareTest extends TestCase
{
    use RefreshDatabase;

    private const SHARED = 'The testing chapter explains how unit tests and feature tests protect the system from regressions during every single release of the application';

    private User $lecturer;

    private Subject $subject;

    private CourseClass $swe5;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lecturer = User::factory()->create(['role' => 'lecturer']);
        $this->subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Apps']);
        $this->swe5 = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'SWE 5', 'lecturer_id' => $this->lecturer->id]);
    }

    private function group(string $name, ?CourseClass $class, ?string $text, ?User $lecturer = null): Workgroup
    {
        $group = Workgroup::create([
            'subject_id' => $this->subject->id,
            'course_class_id' => $class?->id,
            'lecturer_id' => ($lecturer ?? $this->lecturer)->id,
            'name' => $name,
        ]);

        if ($text !== null) {
            Report::create(['workgroup_id' => $group->id, 'title' => $name.' report', 'file_path' => 'reports/'.str($name)->slug().'.pdf', 'extracted_text' => $text]);
        }

        return $group;
    }

    public function test_a_pdf_is_only_compared_with_groups_in_the_same_class(): void
    {
        $swe7 = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'SWE 7', 'lecturer_id' => $this->lecturer->id]);
        $alpha = $this->group('Alpha', $this->swe5, self::SHARED.' alpha ending words here');
        $this->group('Beta', $this->swe5, 'Completely different words about databases and normal forms written by another team entirely');
        $this->group('Copy in SWE 7', $swe7, self::SHARED);

        $check = app(PlagiarismService::class)->check($alpha->reports()->first());

        $this->assertSame(['Beta'], array_column($check->details['matches'], 'workgroup'));
        $this->assertLessThan(30, (float) $check->similarity_score);
    }

    public function test_the_final_file_is_used_instead_of_an_older_upload(): void
    {
        $alpha = $this->group('Alpha', $this->swe5, 'An older draft upload that nobody should compare anymore because the final file replaced it');
        $final = Report::create(['workgroup_id' => $alpha->id, 'title' => 'Final', 'file_path' => 'reports/final.pdf', 'extracted_text' => self::SHARED]);
        $alpha->update(['final_report_id' => $final->id, 'finalized_at' => now()]);
        // A newer upload exists, but the final file still wins.
        Report::create(['workgroup_id' => $alpha->id, 'title' => 'Later upload', 'file_path' => 'reports/later.pdf', 'extracted_text' => 'later']);

        $this->assertTrue(app(PlagiarismService::class)->submissionFor($alpha->fresh())->is($final));
    }

    public function test_two_groups_are_compared_with_their_matching_passages(): void
    {
        $alpha = $this->group('Alpha', $this->swe5, 'Our introduction is our own. '.self::SHARED.' Our conclusion is also written by us.');
        $beta = $this->group('Beta', $this->swe5, 'Beta wrote a different start. '.self::SHARED.' Then Beta ends differently.');

        $this->actingAs($this->lecturer)
            ->getJson(route('lecturer.plagiarism.compare', ['left' => $alpha->id, 'right' => $beta->id]))
            ->assertOk()
            ->assertJsonPath('left.name', 'Alpha')
            ->assertJsonPath('right.file', 'Beta report')
            ->assertJsonPath('passages.0', self::SHARED)
            ->assertJsonStructure(['score', 'risk', 'left_share', 'right_share', 'passages']);
    }

    public function test_compare_rejects_groups_from_different_classes_or_without_a_pdf(): void
    {
        $swe7 = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'SWE 7', 'lecturer_id' => $this->lecturer->id]);
        $alpha = $this->group('Alpha', $this->swe5, self::SHARED);
        $other = $this->group('Other class', $swe7, self::SHARED);
        $empty = $this->group('No PDF', $this->swe5, null);

        $this->actingAs($this->lecturer)
            ->getJson(route('lecturer.plagiarism.compare', ['left' => $alpha->id, 'right' => $other->id]))
            ->assertStatus(422)->assertJsonPath('message', 'Choose two groups from the same class.');

        $this->actingAs($this->lecturer)
            ->getJson(route('lecturer.plagiarism.compare', ['left' => $alpha->id, 'right' => $empty->id]))
            ->assertStatus(422)->assertJsonPath('message', fn (string $text) => str_starts_with($text, 'No PDF has no PDF yet.'));

        $this->actingAs($this->lecturer)
            ->getJson(route('lecturer.plagiarism.compare', ['left' => $alpha->id, 'right' => $alpha->id]))
            ->assertStatus(422)->assertJsonValidationErrors('right');
    }

    public function test_whole_class_lists_every_pair_highest_first_and_the_groups_without_a_pdf(): void
    {
        $this->group('Alpha', $this->swe5, self::SHARED.' plus a short ending from alpha');
        $this->group('Beta', $this->swe5, self::SHARED.' plus a short ending from beta');
        $this->group('Gamma', $this->swe5, 'Gamma wrote a fully original report about accessibility guidelines and colour contrast checks');
        $this->group('Delta', $this->swe5, null);

        $response = $this->actingAs($this->lecturer)
            ->getJson(route('lecturer.plagiarism.class', $this->swe5))
            ->assertOk()
            ->assertJsonCount(3, 'pairs')
            ->assertJsonPath('pairs.0.left.name', 'Alpha')
            ->assertJsonPath('pairs.0.right.name', 'Beta')
            ->assertJsonPath('pairs.0.risk', 'High')
            ->assertJsonPath('missing', ['Delta']);

        $this->assertGreaterThan($response->json('pairs.1.score'), $response->json('pairs.0.score'));
    }

    public function test_another_lecturer_cannot_compare_my_groups(): void
    {
        $alpha = $this->group('Alpha', $this->swe5, self::SHARED);
        $beta = $this->group('Beta', $this->swe5, self::SHARED);
        $stranger = User::factory()->create(['role' => 'lecturer']);

        $this->actingAs($stranger)
            ->getJson(route('lecturer.plagiarism.compare', ['left' => $alpha->id, 'right' => $beta->id]))
            ->assertForbidden();

        $this->actingAs($stranger)
            ->getJson(route('lecturer.plagiarism.class', $this->swe5))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'team_member']))
            ->getJson(route('lecturer.plagiarism.class', $this->swe5))
            ->assertForbidden();
    }

    public function test_page_shows_the_class_section_with_each_groups_pdf(): void
    {
        $alpha = $this->group('Alpha', $this->swe5, self::SHARED);
        $final = $alpha->reports()->first();
        $alpha->update(['final_report_id' => $final->id, 'finalized_at' => now()]);
        $this->group('Beta', $this->swe5, null);

        $this->actingAs($this->lecturer)
            ->get(route('lecturer.plagiarism.checker'))
            ->assertOk()
            ->assertSee('css/lecturer-dashboard.css', false)
            ->assertSee('Compare groups in a class')
            ->assertSee('<option value="'.$this->swe5->id.'" selected>WAD201 · SWE 5</option>', false)
            ->assertSeeInOrder(['Alpha', 'Alpha report', 'Final file', 'Beta', 'No PDF yet'])
            ->assertSee('Check whole class')
            ->assertSee('Beta (no PDF)');
    }

    public function test_compare_selects_start_on_groups_that_have_a_pdf(): void
    {
        $this->group('Alpha', $this->swe5, null);
        $beta = $this->group('Beta', $this->swe5, self::SHARED);
        $gamma = $this->group('Gamma', $this->swe5, self::SHARED);

        $html = $this->actingAs($this->lecturer)->get(route('lecturer.plagiarism.checker'))->getContent();

        $this->assertMatchesRegularExpression('/data-pick="left">.*?<option value="'.$beta->id.'" selected>/s', $html);
        $this->assertMatchesRegularExpression('/data-pick="right">.*?<option value="'.$gamma->id.'" selected>/s', $html);
    }

    public function test_page_opens_on_the_class_from_the_link_and_sidebar_groups_know_their_class(): void
    {
        $swe6 = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'SWE 6', 'lecturer_id' => $this->lecturer->id]);
        $alpha = $this->group('Alpha', $this->swe5, self::SHARED);
        $this->group('Beta', $this->swe5, self::SHARED);
        $gamma = $this->group('Gamma', $swe6, self::SHARED);
        $this->group('Delta', $swe6, self::SHARED);

        // Without ?class= the first class (SWE 5) is open.
        $this->actingAs($this->lecturer)->get(route('lecturer.plagiarism.checker'))
            ->assertSee('<option value="'.$this->swe5->id.'" selected>WAD201 · SWE 5</option>', false)
            ->assertSee('<div class="pc-class" data-class-id="'.$swe6->id.'"  hidden >', false)
            ->assertSee('data-class-id="'.$gamma->course_class_id.'"', false)
            ->assertSee('data-class-id="'.$alpha->course_class_id.'"', false);

        // From the SWE 6 class page, SWE 6 opens.
        $this->actingAs($this->lecturer)->get(route('lecturer.plagiarism.checker', ['class' => $swe6->id]))
            ->assertSee('<option value="'.$swe6->id.'" selected>WAD201 · SWE 6</option>', false)
            ->assertSee('<div class="pc-class" data-class-id="'.$this->swe5->id.'"  hidden >', false);

        // Someone else's class id is ignored.
        $otherClass = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'SWE 9']);
        $this->actingAs($this->lecturer)->get(route('lecturer.plagiarism.checker', ['class' => $otherClass->id]))
            ->assertSee('<option value="'.$this->swe5->id.'" selected>', false)
            ->assertDontSee('SWE 9');
    }

    public function test_class_page_has_a_check_plagiarism_button_for_that_class(): void
    {
        $swe6 = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'SWE 6', 'lecturer_id' => $this->lecturer->id]);
        $this->group('Gamma', $swe6, self::SHARED);
        $this->group('Delta', $swe6, self::SHARED);
        $this->group('Lonely', $this->swe5, self::SHARED);

        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 6']))
            ->assertOk()
            ->assertSee(route('lecturer.plagiarism.checker', ['class' => $swe6->id]).'#compare', false);

        // One group alone has nobody to compare with: no button.
        $this->actingAs($this->lecturer)->get(route('lecturer.classes.show', [$this->subject, 'SWE 5']))
            ->assertDontSee('Check plagiarism');
    }

    public function test_check_pdf_asks_the_class_table_to_refresh_without_a_reload(): void
    {
        // plagiarism-checker.js announces a finished check; plagiarism-compare.js reloads the tables.
        $this->assertStringContainsString("new CustomEvent('plagiarism:checked'", file_get_contents(public_path('js/plagiarism-checker.js')));
        $this->assertStringContainsString("addEventListener('plagiarism:checked', refreshTables)", file_get_contents(public_path('js/plagiarism-compare.js')));

        // The page it re-reads keeps the chosen class (?class=), so the right table comes back.
        $swe6 = CourseClass::create(['subject_id' => $this->subject->id, 'name' => 'SWE 6', 'lecturer_id' => $this->lecturer->id]);
        $this->group('Gamma', $swe6, self::SHARED);
        $this->actingAs($this->lecturer)->get(route('lecturer.plagiarism.checker', ['class' => $swe6->id]))
            ->assertSee('<div class="pc-class" data-class-id="'.$swe6->id.'" >', false);
    }

    public function test_matching_passages_ignore_short_common_phrases(): void
    {
        $result = app(SimilarityService::class)->matchingPassages(
            'Chapter one introduction. '.self::SHARED.'. The end of our report.',
            'Chapter one introduction. Something else entirely that is not copied at all from anybody. The end of our report.',
        );

        // "Chapter one introduction" and "The end of our report" are under 8 words: not passages.
        $this->assertSame([], $result['passages']);
        $this->assertGreaterThan(0, $result['left_share']);
    }
}
