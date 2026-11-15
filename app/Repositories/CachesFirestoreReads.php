<?php

namespace App\Repositories;

use WeakMap;

/**
 * Per-request read cache, one bucket per Firestore client. Repeated reads of the
 * same record or query inside a request cost one network round trip; any write to
 * the same scope (collection) clears that scope.
 */
trait CachesFirestoreReads
{
    private static ?WeakMap $readCache = null;

    private function remember(string $scope, string $key, callable $load): mixed
    {
        self::$readCache ??= new WeakMap;
        $bucket = self::$readCache[$this->firestore] ?? [];
        $full = $scope.'|'.$key;

        if (! array_key_exists($full, $bucket)) {
            $bucket[$full] = $load();
            self::$readCache[$this->firestore] = $bucket;
        }

        return $bucket[$full];
    }

    /** Returns an already-read result without ever hitting the network. */
    private function peekRead(string $scope, string $key): mixed
    {
        return (self::$readCache[$this->firestore] ?? [])[$scope.'|'.$key] ?? null;
    }

    /** How many cached results of this scope start with the given key prefix. */
    private function countReads(string $scope, string $prefix): int
    {
        $needle = $scope.'|'.$prefix;

        return count(array_filter(
            array_keys(self::$readCache[$this->firestore] ?? []),
            fn (string $k): bool => str_starts_with($k, $needle),
        ));
    }

    private function forgetReads(string $scope): void
    {
        self::$readCache ??= new WeakMap;
        $bucket = self::$readCache[$this->firestore] ?? [];

        self::$readCache[$this->firestore] = array_filter(
            $bucket,
            fn (string $k): bool => ! str_starts_with($k, $scope.'|'),
            ARRAY_FILTER_USE_KEY,
        );
    }
}