<?php

namespace App\Session;

use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\Container\Container;
use SessionHandlerInterface;

/** Stores Laravel sessions in Firestore (collection app_sessions) instead of the SQL sessions table. */
class FirestoreSessionHandler implements SessionHandlerInterface
{
    public function __construct(
        private readonly SessionRepository $sessions,
        private readonly int $minutes,
        private readonly Container $container,
    ) {}

    public function open($path, $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read($id): string|false
    {
        $record = $this->sessions->find($id);

        if ($record === null || ($record['last_activity'] ?? 0) <= time() - $this->minutes * 60) {
            return '';
        }

        return (string) base64_decode((string) ($record['payload'] ?? ''), true);
    }

    public function write($id, $data): bool
    {
        $request = $this->container->bound('request') ? $this->container->make('request') : null;

        $this->sessions->save($id, [
            'payload' => base64_encode($data),
            'user_id' => $this->userId(),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 500) : null,
            'last_activity' => time(),
        ]);

        return true;
    }

    public function destroy($id): bool
    {
        $this->sessions->delete($id);

        return true;
    }

    public function gc($max_lifetime): int|false
    {
        return $this->sessions->deleteExpired(time() - (int) $max_lifetime);
    }

    private function userId(): ?int
    {
        $id = $this->container->bound(Guard::class) ? $this->container->make(Guard::class)->id() : null;

        return $id === null ? null : (int) $id;
    }
}
