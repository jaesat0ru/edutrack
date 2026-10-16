<?php

namespace App\Console\Commands;

use App\Services\FirestoreTaskMigration;
use Illuminate\Console\Command;

class MigrateFirestoreTasksToWorkgroups extends Command
{
    protected $signature = 'firestore:tasks-to-workgroups
                            {--dry-run : Count and validate tasks without moving them}
                            {--force : Write tasks under workgroups and delete the top-level source documents}';

    protected $description = 'Move Firestore Tasks documents into their workgroups/{id}/tasks subcollections';

    public function handle(FirestoreTaskMigration $migration): int
    {
        $dryRun = $this->option('dry-run') || ! $this->option('force');
        $count = $migration->transfer($dryRun);

        if ($dryRun) {
            $this->info("Validated {$count} task(s); no Firestore documents were changed.");
            $this->line('Pass --force to move them.');

            return self::SUCCESS;
        }

        $this->info("Moved {$count} task(s) into their workgroups.");

        return self::SUCCESS;
    }
}
