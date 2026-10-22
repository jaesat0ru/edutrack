<?php

namespace App\Console\Commands;

use App\Session\SessionRepository;
use Illuminate\Console\Command;

class PruneSessions extends Command
{
    protected $signature = 'sessions:prune';

    protected $description = 'Delete expired sessions from Firestore (replaces the per-request cleanup lottery)';

    public function handle(SessionRepository $sessions): int
    {
        $deleted = $sessions->deleteExpired(time() - (int) config('session.lifetime') * 60);

        $this->info("Deleted {$deleted} expired session(s).");

        return self::SUCCESS;
    }
}
