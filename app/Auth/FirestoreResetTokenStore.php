<?php

namespace App\Auth;

use Kreait\Firebase\Contract\Firestore;

class FirestoreResetTokenStore implements ResetTokenStore
{
    private const COLLECTION = 'app_password_reset_tokens';

    public function __construct(private readonly Firestore $firestore) {}

    public function find(string $email): ?array
    {
        $snapshot = $this->collection()->document($this->key($email))->snapshot();

        return $snapshot->exists() ? $snapshot->data() : null;
    }

    public function put(string $email, array $record): void
    {
        $this->collection()->document($this->key($email))->set($record);
    }

    public function delete(string $email): void
    {
        $this->collection()->document($this->key($email))->delete();
    }

    public function deleteBefore(string $createdAt): void
    {
        foreach ($this->collection()->where('created_at', '<', $createdAt)->documents() as $snapshot) {
            $snapshot->reference()->delete();
        }
    }

    // Emails can contain characters Firestore ids dislike, so the id is a hash.
    private function key(string $email): string
    {
        return sha1(mb_strtolower($email));
    }

    private function collection()
    {
        return $this->firestore->database()->collection(self::COLLECTION);
    }
}
