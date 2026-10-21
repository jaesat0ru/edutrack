<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\User;
use Illuminate\Console\Command;

class BackfillColleagueUpdate extends Command
{
    protected $signature = 'firestore:backfill-colleague-update {--dry-run : Only count what would change}';

    protected $description = 'One-off: turn contribution alerts on for every user and align task completion with status (pending 0, in progress 50)';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $users = 0;
        $tasks = 0;

        foreach (User::query()->get() as $user) {
            if ($user->notify_contribution !== true) {
                $users++;
                $dry || $user->update(['notify_contribution' => true]);
            }
        }

        foreach (Task::all() as $task) {
            $target = match ($task->status) {
                'pending' => 0,
                'in_progress' => 50,
                default => null,
            };

            if ($target !== null && (int) $task->completion_percentage !== $target) {
                $tasks++;
                $dry || $task->update(['completion_percentage' => $target]);
            }
        }

        $this->info(($dry ? 'Would update' : 'Updated')." {$users} user(s) and {$tasks} task(s).");

        return self::SUCCESS;
    }
}
