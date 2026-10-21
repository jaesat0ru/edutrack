<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Services\HistoryService;
use Illuminate\Console\Command;

class SendDeadlineReminders extends Command
{
    protected $signature = 'history:deadline-reminders';

    protected $description = 'Record a history-event deadline reminder for every task due tomorrow';

    public function handle(HistoryService $history): int
    {
        $from = now()->addDay()->startOfDay();
        $to = now()->addDay()->endOfDay();
        $tasks = Task::all()->filter(fn (Task $task): bool => $task->status !== 'completed'
            && $task->assigned_to !== null
            && $task->due_date !== null
            && $task->due_date->between($from, $to));
        $created = 0;

        foreach ($tasks as $task) {
            $label = $task->workgroup?->subject?->code ?? $task->workgroup?->name ?? $task->title;

            $event = $history->record(
                $task->assignee,
                'deadline',
                'Deadline reminder',
                "{$label} is due tomorrow.",
                $task->workgroup,
            );

            if ($event !== null) {
                $created++;
            }
        }

        $this->info("Created {$created} deadline reminder(s).");

        return self::SUCCESS;
    }
}
