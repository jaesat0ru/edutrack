<?php

namespace Tests\Support;

use Illuminate\Support\Carbon;

/** Strictly increasing timestamps, even when tests freeze time, so "latest" ordering is deterministic. */
class MonotonicClock
{
    private static ?Carbon $last = null;

    public static function next(): string
    {
        $now = now()->utc();
        if (self::$last !== null && $now->lessThanOrEqualTo(self::$last)) {
            $now = self::$last->copy()->addMicrosecond();
        }

        self::$last = $now->copy();

        return $now->format('Y-m-d\TH:i:s.u\Z');
    }
}
