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

    /** @var array{id: string, payload: string, user_id: ?int, last_activity: int}|null What this request read, to skip identical writes. */
    private ?array $loaded = null;

    /** A session untouched for less than this many seconds is not rewritten when nothing changed. */
    private const REFRESH_AFTER = 60;

    public function read($id): string|false
    {
        $record = $this->sessions->find($id);

        if ($record === null || ($record['last_activity'] ?? 0) <= time() - $this->minutes * 60) {
            $this->loaded = null;

            return '';
        }

        $this->loaded = [
            'id' => $id,
            'payload' => (string) ($record['payload'] ?? ''),
            'user_id' => isset($record['user_id']) ? (int) $record['user_id'] : null,
            'last_activity' => (int) ($record['last_activity'] ?? 0),
        ];

        return (string) base64_decode($this->loaded['payload'], true);
    }

    public function write($id, $data): bool
    {
        $payload = base64_encode($data);
        $userId = $this->userId();

        if ($this->loaded !== null
            && $this->loaded['id'] === $id
            && $this->loaded['payload'] === $payload
            && $this->loaded['user_id'] === $userId
            && time() - $this->loaded['last_activity'] < self::REFRESH_AFTER) {
            return true;
        }

        $request = $this->container->bound('request') ? $this->container->make('request') : null;

        $this->sessions->save($id, [
            'payload' => $payload,
            'user_id' => $userId,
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
