<?php

namespace App\Observers;

use App\Jobs\MirrorToFirestore;
use App\Services\FirestoreMirror;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

class FirestoreMirrorObserver
{
    public function saved(Model $model): void
    {
        $this->queue($model);
    }

    public function deleted(Model $model): void
    {
        $this->queue($model);
    }

    // A mirror problem must never break the page; MySQL already has the data.
    private function queue(Model $model): void
    {
        if (! FirestoreMirror::enabled()) {
            return;
        }

        try {
            MirrorToFirestore::dispatch(
                $model->getTable(),
                (int) $model->getKey(),
                $model->getTable() === 'tasks' ? (int) $model->workgroup_id : null,
            );
        } catch (Throwable $exception) {
            Log::warning('Firestore mirror could not be queued', [
                'table' => $model->getTable(),
                'message' => $exception->getMessage(),
            ]);
        }
    }
}
