<?php

namespace App\Session;

use Kreait\Firebase\Contract\Firestore;

class FirestoreSessionRepository implements SessionRepository
{
    private const COLLECTION = 'app_sessions';

    public function __construct(private readonly Firestore $firestore) {}

    public function find(string $id): ?array
    {
        $snapshot = $this->collection()->document($id)->snapshot();

        return $snapshot->exists() ? $snapshot->data() + ['id' => $snapshot->id()] : null;
    }

    public function save(string $id, array $record): void
    {
        $this->collection()->document($id)->set($record);
    }

    public function delete(string $id): void
    {
        $this->collection()->document($id)->delete();
    }

    public function deleteExpired(int $before): int
    {
        $deleted = 0;

        foreach ($this->collection()->where('last_activity', '<', $before)->documents() as $snapshot) {
            $snapshot->reference()->delete();
            $deleted++;
        }

        return $deleted;
    }

    public function active(int $since, int $limit = 50): array
    {
        $records = [];

        foreach ($this->collection()->where('last_activity', '>=', $since)->documents() as $snapshot) {
            $records[] = $snapshot->data() + ['id' => $snapshot->id()];
        }

        usort($records, fn (array $a, array $b): int => $b['last_activity'] <=> $a['last_activity']);

        return array_slice($records, 0, $limit);
    }

    public function countActive(int $since): int
    {
        $count = 0;

        foreach ($this->collection()->where('last_activity', '>=', $since)->documents() as $unused) {
            $count++;
        }

        return $count;
    }

    private function collection()
    {
        return $this->firestore->database()->collection(self::COLLECTION);
    }
}
