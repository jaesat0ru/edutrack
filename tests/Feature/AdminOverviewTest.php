<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\SystemDataController;
use App\Models\Report;
use App\Models\Subject;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Models\User;
use App\Models\Workgroup;
use App\Services\AdminOverviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AdminOverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    /** @var array<int, string> log files written by a test, removed afterwards */
    private array $logFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        // A Wednesday, so Mon–Tue have happened and Thu–Sun have not.
        $this->travelTo(Carbon::parse('2026-10-21 10:00:00'));
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    protected function tearDown(): void
    {
        foreach ($this->logFiles as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function signIn(string $date, int $userId): void
    {
        $file = SystemDataController::securityLogFile($date);
        @mkdir(dirname($file), 0775, true);

        if (! in_array($file, $this->logFiles, true)) {
            @unlink($file);
            $this->logFiles[] = $file;
        }

        file_put_contents($file, "[{$date} 09:00:00] testing.INFO: login_succeeded {\"user_id\":{$userId}}\n", FILE_APPEND);
    }

    private function group(): Workgroup
    {
        $subject = Subject::create(['code' => 'WAD201', 'name' => 'Web Apps']);

        return Workgroup::create(['subject_id' => $subject->id, 'name' => 'Alpha Team']);
    }

    public function test_dashboard_shows_the_three_widgets_between_the_cards_and_user_management(): void
    {
        // Other tests log in too (into the test log, never the real one); start this check from an empty fortnight.
        for ($day = 0; $day < 14; $day++) {
            @unlink(SystemDataController::securityLogFile(now()->subDays($day)->format('Y-m-d')));
        }

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Reports Generated', 'Sign-ins this week', 'October 2026', 'Monthly activity', 'User Management'])
            ->assertSee('css/admin-overview.css', false)
            ->assertSee('js/admin-overview.js', false)
            // Empty states.
            ->assertSee('No sign-ins recorded in the last two weeks.')
            ->assertSee('No task deadlines this month.')
            ->assertSee('No activity in the last six months yet.');
    }

    public function test_sign_ins_count_each_person_once_per_day_and_per_week(): void
    {
        $aina = User::factory()->create();
        $bala = User::factory()->create();

        $this->signIn('2026-10-19', $aina->id);   // Monday
        $this->signIn('2026-10-21', $aina->id);   // Wednesday, twice
        $this->signIn('2026-10-21', $aina->id);
        $this->signIn('2026-10-21', $bala->id);
        $this->signIn('2026-10-14', $bala->id);   // last Wednesday

        $signIns = app(AdminOverviewService::class)->signInsByDay();

        $this->assertSame([1, 0, 2, null, null, null, null], $signIns['this_week']);
        $this->assertSame([0, 0, 1, 0, 0, 0, 0], $signIns['last_week']);
        $this->assertSame(2, $signIns['this_total']); // Aina once, not twice
        $this->assertSame(1, $signIns['last_total']);
    }

    public function test_calendar_marks_deadline_days_and_lists_what_is_due(): void
    {
        $group = $this->group();
        Task::create(['workgroup_id' => $group->id, 'title' => 'Login page', 'status' => 'in_progress', 'due_date' => '2026-10-21 23:59:00']);
        Task::create(['workgroup_id' => $group->id, 'title' => 'Next month task', 'status' => 'pending', 'due_date' => '2026-11-03 23:59:00']);

        Task::create(['workgroup_id' => $group->id, 'title' => 'Second task today', 'status' => 'pending', 'due_date' => '2026-10-21 12:00:00']);

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertSee('ao-day--today ao-day--due ao-day--selected', false)
            ->assertSee('Due 21 Oct')
            ->assertSee('<span class="ao-due__count">2 tasks</span>', false)
            // A busy day scrolls inside this box instead of stretching the panel.
            ->assertSee('<div class="ao-due__list">', false)
            ->assertSee('Login page')
            ->assertSee('WAD201 · Alpha Team')
            ->assertDontSee('Next month task');

        // The arrows change the month; a bad value falls back to this month.
        $this->actingAs($this->admin)->get(route('admin.dashboard', ['month' => '2026-11']))
            ->assertSee('November 2026')
            ->assertSee('Next month task');

        $this->actingAs($this->admin)->get(route('admin.dashboard', ['month' => 'not-a-month']))
            ->assertSee('October 2026');
    }

    public function test_calendar_always_has_six_rows_so_its_height_never_jumps(): void
    {
        $service = app(AdminOverviewService::class);

        foreach (['2026-10', '2026-11', '2026-02', '2027-05'] as $month) {
            $weeks = $service->deadlineCalendar($month)['weeks'];
            $this->assertCount(6, $weeks, $month);
            $this->assertSame(Carbon::parse($month.'-01')->daysInMonth, count(array_filter(array_merge(...$weeks))), $month);
        }
    }

    public function test_monthly_activity_counts_tasks_approved_work_and_progress_reports(): void
    {
        $group = $this->group();
        $student = User::factory()->create();
        $task = Task::create(['workgroup_id' => $group->id, 'assigned_to' => $student->id, 'title' => 'Part', 'status' => 'completed']);
        TaskSubmission::create(['task_id' => $task->id, 'user_id' => $student->id, 'link' => 'https://example.test', 'status' => 'approved', 'reviewed_at' => now()]);
        TaskSubmission::create(['task_id' => $task->id, 'user_id' => $student->id, 'link' => 'https://example.test/2', 'status' => 'submitted']);
        Report::create(['workgroup_id' => $group->id, 'title' => 'Progress', 'file_path' => 'reports/generated/progress.json']);
        Report::create(['workgroup_id' => $group->id, 'title' => 'Uploaded PDF', 'file_path' => 'reports/uploads/file.pdf']);

        $months = app(AdminOverviewService::class)->monthlyActivity();

        $this->assertCount(6, $months);
        $this->assertSame(['label' => 'Oct', 'tasks' => 1, 'approved' => 1, 'reports' => 1], end($months));
        $this->assertSame(['label' => 'May', 'tasks' => 0, 'approved' => 0, 'reports' => 0], $months[0]);
    }
}
