<?php

namespace Tests\Unit;

use App\Session\FirestoreSessionHandler;
use Illuminate\Container\Container;
use PHPUnit\Framework\TestCase;
use Tests\Support\InMemorySessionRepository;

class FirestoreSessionHandlerTest extends TestCase
{
    private function handler(InMemorySessionRepository $store, int $minutes = 120): FirestoreSessionHandler
    {
        return new FirestoreSessionHandler($store, $minutes, new Container);
    }

    public function test_write_then_read_round_trips_the_payload(): void
    {
        $handler = $this->handler($store = new InMemorySessionRepository);

        $handler->write('abc', "payload|with\0binary");

        $this->assertSame("payload|with\0binary", $handler->read('abc'));
        $this->assertNull($store->find('abc')['user_id']);
    }

    public function test_unknown_and_expired_sessions_read_as_empty(): void
    {
        $store = new InMemorySessionRepository;
        $store->save('old', ['payload' => base64_encode('x'), 'user_id' => null, 'ip_address' => null, 'user_agent' => null, 'last_activity' => time() - 3 * 3600]);
        $handler = $this->handler($store);

        $this->assertSame('', $handler->read('missing'));
        $this->assertSame('', $handler->read('old'));
    }

    public function test_destroy_removes_the_session(): void
    {
        $handler = $this->handler($store = new InMemorySessionRepository);
        $handler->write('abc', 'x');

        $handler->destroy('abc');

        $this->assertNull($store->find('abc'));
    }

    public function test_gc_removes_only_stale_sessions(): void
    {
        $store = new InMemorySessionRepository;
        $store->save('old', ['payload' => '', 'user_id' => null, 'ip_address' => null, 'user_agent' => null, 'last_activity' => time() - 7200]);
        $store->save('new', ['payload' => '', 'user_id' => null, 'ip_address' => null, 'user_agent' => null, 'last_activity' => time()]);

        $this->assertSame(1, $this->handler($store)->gc(3600));
        $this->assertNull($store->find('old'));
        $this->assertNotNull($store->find('new'));
    }
}
