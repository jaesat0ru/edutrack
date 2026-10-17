<?php

namespace App\Jobs;

use App\Services\FirestoreMirror;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MirrorToFirestore implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public readonly string $table,
        public readonly int $id,
        public readonly ?int $parentId = null,
    ) {}

    public function handle(FirestoreMirror $mirror): void
    {
        // Re-reads the row when it runs, so the latest MySQL state is always what gets mirrored.
        $mirror->sync($this->table, $this->id, $this->parentId);
    }
}
