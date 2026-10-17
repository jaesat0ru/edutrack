<?php

namespace App\Console\Commands;

use App\Services\FirestoreMirror;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class MirrorMysqlToFirestore extends Command
{
    protected $signature = 'firestore:mirror-all {--prune : Also delete Firestore documents whose MySQL row no longer exists}';

    protected $description = 'Copy every mirrored MySQL table to Cloud Firestore (merge; deletes only with --prune)';

    public function handle(FirestoreMirror $mirror): int
    {
        if (! FirestoreMirror::enabled()) {
            $this->error('Set FIREBASE_CREDENTIALS first.');

            return self::FAILURE;
        }

        foreach (FirestoreMirror::MODELS as $model) {
            $table = (new $model)->getTable();
            $count = 0;

            DB::table($table)->orderBy('id')->each(function ($row) use ($mirror, $table, &$count): void {
                $mirror->sync($table, (int) $row->id);
                $count++;
            });

            $this->line("{$table}: {$count} mirrored");

            if ($this->option('prune')) {
                $this->line("{$table}: {$mirror->prune($table)} stale documents deleted");
            }
        }

        return self::SUCCESS;
    }
}
