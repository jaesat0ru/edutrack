<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

/**
 * Runs the daily alerts when an outside scheduler (cron-job.org) opens this address,
 * because the host runs no scheduler of its own.
 *
 * No login: the long secret CRON_TOKEN in the address is the only key.
 * Without a CRON_TOKEN of at least 32 characters the address does not exist (404).
 */
class DailyAlertsController extends Controller
{
    public function __invoke(string $token): JsonResponse
    {
        $expected = (string) config('services.cron.token');

        abort_if(strlen($expected) < 32 || ! hash_equals($expected, $token), 404);

        // At most once a day, so opening the address again never sends double alerts.
        $day = today()->toDateString();
        $lock = 'daily-alerts:'.$day;

        if (! Cache::add($lock, true, now()->endOfDay())) {
            return response()->json(['status' => 'already ran today', 'date' => $day]);
        }

        try {
            Artisan::call('history:deadline-reminders');
            $deadlines = trim(Artisan::output());
            Artisan::call('history:risk-alerts');
            $risk = trim(Artisan::output());
        } catch (\Throwable $exception) {
            // Let the next call try again instead of skipping the whole day.
            Cache::forget($lock);

            throw $exception;
        }

        return response()->json(['status' => 'done', 'date' => $day, 'deadlines' => $deadlines, 'risk' => $risk]);
    }
}
