<?php

namespace Tests\Support;

use App\Session\SessionRepository;

class InMemorySessionRepository implements SessionRepository
{
    /** @var array<string, array> */
    public array $records = [];

    public function find(string $id): ?array
    {
        return isset($this->records[$id]) ? $this->records[$id] + ['id' => $id] : null;
    }

    public function save(string $id, array $record): void
    {
        $this->records[$id] = $record;
    }

    public function delete(string $id): void
    {
        unset($this->records[$id]);
    }

    public function deleteExpired(int $before): int
    {
        $stale = array_filter($this->records, fn (array $r) => $r['last_activity'] < $before);
        $this->records = array_diff_key($this->records, $stale);

        return count($stale);
    }

    public function active(int $since, int $limit = 50): array
    {
        $rows = [];
        foreach ($this->records as $id => $record) {
            if ($record['last_activity'] >= $since) {
                $rows[] = $record + ['id' => $id];
            }
        }
        usort($rows, fn (array $a, array $b) => $b['last_activity'] <=> $a['last_activity']);

        return array_slice($rows, 0, $limit);
    }

    public function countActive(int $since): int
    {
        return count(array_filter($this->records, fn (array $r) => $r['last_activity'] >= $since));
    }
}
