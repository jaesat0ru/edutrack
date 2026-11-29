<?php

namespace App\Console\Commands;

use App\Mail\DeadlineReminderMail;
use App\Models\Task;
use App\Services\HistoryService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendDeadlineReminders extends Command
{
    protected $signature = 'history:deadline-reminders';

    protected $description = 'Record a deadline reminder every day for the 3 days before an unfinished task is due, and an overdue notice the day after; also email them to users who switched on Email notifications';

    public function handle(HistoryService $history): int
    {
        $today = today();
        $created = 0;
        $emailed = 0;

        $tasks = Task::all()->filter(fn (Task $task): bool => $task->status !== 'completed'
            && $task->assigned_to !== null
            && $task->due_date !== null);

        foreach ($tasks as $task) {
            if ($task->assignee === null) {
                continue;
            }

            // Runs once a day: 3 days left, 2 days left, due tomorrow, then one overdue notice.
            $daysLeft = (int) $today->diffInDays($task->due_date->copy()->startOfDay(), false);

            if ($daysLeft >= 1 && $daysLeft <= 3) {
                $label = $task->workgroup?->subject?->code ?? $task->workgroup?->name ?? $task->title;
                $title = 'Deadline reminder';
                $message = $daysLeft === 1 ? "{$label} is due tomorrow." : "{$label} is due in {$daysLeft} days.";
            } elseif ($daysLeft === -1) {
                $label = $task->workgroup?->subject?->code ?? $task->workgroup?->name ?? 'Your task';
                $title = 'Task overdue';
                $message = "{$label}: \"{$task->title}\" was due yesterday and is not finished yet.";
            } else {
                continue;
            }

            // Null when the user switched deadline alerts off; then no email either.
            if ($history->record($task->assignee, 'deadline', $title, $message, $task->workgroup) === null) {
                continue;
            }

            $created++;

            if ($this->email($task, $title, $message)) {
                $emailed++;
            }
        }

        $this->info("Created {$created} deadline reminder(s) and overdue notice(s), emailed {$emailed}.");

        return self::SUCCESS;
    }

    private function email(Task $task, string $title, string $message): bool
    {
        $user = $task->assignee;

        if (! $user->email_alerts || blank($user->email)) {
            return false;
        }

        try {
            Mail::to($user->email)->send(new DeadlineReminderMail(
                $user->name,
                $title,
                $message,
                $task->title,
                route('tasks.show', $task),
            ));

            return true;
        } catch (\Throwable $exception) {
            // One failed email must not stop the other reminders.
            report($exception);

            return false;
        }
    }
}
