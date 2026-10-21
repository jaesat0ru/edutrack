<?php

namespace App\Services;

use Google\Cloud\Firestore\Transaction;
use Kreait\Firebase\Contract\Firestore;

class FirestoreNumericIdGenerator
{
    public function __construct(
        private readonly Firestore $firestore,
    ) {}

    public function next(string $counter): int
    {
        $database = $this->firestore->database();

        return $database->runTransaction(function (Transaction $transaction) use ($counter, $database): int {
            $document = $database->collection('counters')->document($counter);
            $snapshot = $transaction->snapshot($document);
            $next = (int) (($snapshot->data()['value'] ?? 0) + 1);
            $timestamp = now()->utc()->format('Y-m-d\TH:i:s.u\Z');

            $payload = [
                'value' => $next,
                'updated_at' => $timestamp,
            ];

            if ($snapshot->exists()) {
                $transaction->set($document, $payload + ['created_at' => $snapshot->data()['created_at'] ?? $timestamp]);
            } else {
                $transaction->set($document, $payload + ['created_at' => $timestamp]);
            }

            return $next;
        });
    }
}
