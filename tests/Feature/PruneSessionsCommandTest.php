<?php

namespace Tests\Feature;

use Tests\Support\InMemorySessionRepository;
use Tests\TestCase;

class PruneSessionsCommandTest extends TestCase
{
    public function test_command_removes_expired_sessions_and_the_cleanup_lottery_is_off(): void
    {
        $store = new InMemorySessionRepository;
        $store->save('old', ['payload' => '', 'user_id' => null, 'last_activity' => time() - 3 * 3600]);
        $store->save('new', ['payload' => '', 'user_id' => null, 'last_activity' => time()]);
        $this->app->instance(\App\Session\SessionRepository::class, $store);

        $this->artisan('sessions:prune')->expectsOutputToContain('Deleted 1 expired session(s).')->assertSuccessful();

        $this->assertNull($store->find('old'));
        $this->assertNotNull($store->find('new'));
        $this->assertSame([0, 100], config('session.lottery'));
    }
}
