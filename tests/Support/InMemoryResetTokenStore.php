<?php

namespace Tests\Support;

use App\Auth\ResetTokenStore;

class InMemoryResetTokenStore implements ResetTokenStore
{
    /** @var array<string, array> */
    public array $records = [];

    public function find(string $email): ?array
    {
        return $this->records[mb_strtolower($email)] ?? null;
    }

    public function put(string $email, array $record): void
    {
        $this->records[mb_strtolower($email)] = $record;
    }

    public function delete(string $email): void
    {
        unset($this->records[mb_strtolower($email)]);
    }

    public function deleteBefore(string $createdAt): void
    {
        $this->records = array_filter($this->records, fn (array $r) => $r['created_at'] >= $createdAt);
    }
}
