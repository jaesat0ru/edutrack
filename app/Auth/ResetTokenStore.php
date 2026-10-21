<?php

namespace App\Auth;

interface ResetTokenStore
{
    /** @return array{email: string, token: string, created_at: string}|null */
    public function find(string $email): ?array;

    public function put(string $email, array $record): void;

    public function delete(string $email): void;

    /** Removes every token created before the ISO-8601 time. */
    public function deleteBefore(string $createdAt): void;
}
