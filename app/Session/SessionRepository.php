<?php

namespace App\Session;

interface SessionRepository
{
    /** @return array{payload: string, user_id: int|null, ip_address: string|null, user_agent: string|null, last_activity: int}|null */
    public function find(string $id): ?array;

    public function save(string $id, array $record): void;

    public function delete(string $id): void;

    /** Removes sessions last active before the timestamp; returns how many were removed. */
    public function deleteExpired(int $before): int;

    /** @return list<array> Sessions active since the timestamp, newest first. */
    public function active(int $since, int $limit = 50): array;

    public function countActive(int $since): int;
}
