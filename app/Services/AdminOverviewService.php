<?php

namespace App\Services;

use App\Http\Controllers\Admin\SystemDataController;
use App\Http\Controllers\Lecturer\ReportController;
use App\Models\Report;
use App\Models\Task;
use App\Models\TaskSubmission;
use App\Repositories\TaskChildRepository;
use App\Session\SessionRepository;
use Illuminate\Support\Carbon;

/**
 * Numbers for the admin dashboard overview. Everything comes from data EduTrack already
 * records (security log, sessions, tasks, submissions, reports); nothing new is stored.
 */
class AdminOverviewService
{
    /** "Online now" means active in the last few minutes. */
    private const ONLINE_MINUTES = 15;

    /**
     * People who signed in each day, this week (Mon–Sun) against last week.
     * Read from the security log, so "Clear Logs" in System Data resets it.
     *
     * @return array{labels: array<int, string>, this_week: array<int, ?int>, last_week: array<int, int>, this_total: int, last_total: int}
     */
    public function signInsByDay(): array
    {
        $monday = now()->startOfWeek(Carbon::MONDAY);
        $thisWeek = [];
        $lastWeek = [];
        $thisPeople = [];
        $lastPeople = [];

        for ($day = 0; $day < 7; $day++) {
            $date = $monday->copy()->addDays($day);
            $last = $this->peopleWhoSignedInOn($date->copy()->subWeek());
            $lastWeek[] = count($last);
            $lastPeople += $last;

            // Days that have not happened yet are left empty, not drawn as 0.
            if ($date->isAfter(now()->endOfDay())) {
                $thisWeek[] = null;
            } else {
                $today = $this->peopleWhoSignedInOn($date);
                $thisWeek[] = count($today);
                $thisPeople += $today;
            }
        }

        return [
            'labels' => ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
            'this_week' => $thisWeek,
            'last_week' => $lastWeek,
            // Each person once, even if they signed in on several days.
            'this_total' => count($thisPeople),
            'last_total' => count($lastPeople),
        ];
    }

    /** Signed-in people active in the last few minutes. */
    public function onlineNow(): int
    {
        $since = now()->subMinutes(self::ONLINE_MINUTES)->timestamp;

        return collect(app(SessionRepository::class)->active($since, 1000))
            ->pluck('user_id')
            ->filter()
            ->unique()
            ->count();
    }

    /**
     * Tasks created, work approved and progress reports generated in each of the last six months.
     *
     * @return array<int, array{label: string, tasks: int, approved: int, reports: int}>
     */
    public function monthlyActivity(int $months = 6): array
    {
        $rows = [];
        $tasks = Task::all();
        $approved = collect(app(TaskChildRepository::class)->all(TaskChildRepository::SUBMISSIONS))
            ->where('status', TaskSubmission::STATUS_APPROVED)
            ->map(fn (array $row): ?Carbon => ($row['reviewed_at'] ?? $row['created_at'] ?? null) !== null
                ? Carbon::parse($row['reviewed_at'] ?? $row['created_at'])
                : null)
            ->filter();
        $generated = Report::query()->where('file_path', 'like', ReportController::GENERATED_PATH.'%')->get();

        for ($back = $months - 1; $back >= 0; $back--) {
            $start = now()->startOfMonth()->subMonthsNoOverflow($back);
            $end = $start->copy()->endOfMonth();
            $inMonth = fn ($date): bool => $date !== null && Carbon::parse($date)->between($start, $end);

            $rows[] = [
                'label' => $start->format('M'),
                'tasks' => $tasks->filter(fn (Task $task): bool => $inMonth($task->created_at))->count(),
                'approved' => $approved->filter($inMonth)->count(),
                'reports' => $generated->filter(fn (Report $report): bool => $inMonth($report->created_at))->count(),
            ];
        }

        return $rows;
    }

    /**
     * A month calendar with the task deadlines on each day.
     *
     * @return array{month: Carbon, previous: string, next: string, weeks: array<int, array<int, ?int>>, deadlines: array<int, array<int, array{title: string, group: string, done: bool}>>}
     */
    public function deadlineCalendar(?string $month): array
    {
        $first = $this->monthFrom($month);
        $last = $first->copy()->endOfMonth();

        $deadlines = Task::all()
            ->filter(fn (Task $task): bool => $task->due_date !== null && $task->due_date->between($first, $last))
            ->sortBy('due_date')
            ->groupBy(fn (Task $task): int => (int) $task->due_date->format('j'))
            ->map(fn ($tasks) => $tasks->map(fn (Task $task): array => [
                'title' => $task->title,
                'group' => trim(($task->workgroup?->subject?->code ?? '').' · '.($task->workgroup?->name ?? 'No group'), ' ·'),
                'done' => $task->status === 'completed',
            ])->values()->all())
            ->all();

        // Weeks start on Sunday, like the calendar in the design.
        $weeks = [];
        $week = array_fill(0, (int) $first->format('w'), null);

        for ($day = 1; $day <= $last->day; $day++) {
            $week[] = $day;

            if (count($week) === 7) {
                $weeks[] = $week;
                $week = [];
            }
        }

        if ($week !== []) {
            $weeks[] = array_pad($week, 7, null);
        }

        // Always six rows, so the calendar keeps the same height from month to month.
        while (count($weeks) < 6) {
            $weeks[] = array_fill(0, 7, null);
        }

        return [
            'month' => $first,
            'previous' => $first->copy()->subMonthNoOverflow()->format('Y-m'),
            'next' => $first->copy()->addMonthNoOverflow()->format('Y-m'),
            'weeks' => $weeks,
            'deadlines' => $deadlines,
        ];
    }

    private function monthFrom(?string $month): Carbon
    {
        if (is_string($month) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            return Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay();
        }

        return now()->startOfMonth();
    }

    /** @return array<int, true> the ids of the people who signed in that day */
    private function peopleWhoSignedInOn(Carbon $date): array
    {
        $file = SystemDataController::securityLogFile($date->format('Y-m-d'));

        if (! is_file($file)) {
            return [];
        }

        $people = [];

        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            if (preg_match('/\s+\S+\.[A-Z]+:\s+login_succeeded\s*(\{.*\})/', $line, $m)) {
                $userId = json_decode($m[1], true)['user_id'] ?? null;

                if ($userId !== null) {
                    $people[(int) $userId] = true;
                }
            }
        }

        return $people;
    }
}
