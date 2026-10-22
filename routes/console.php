<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('history:deadline-reminders')->dailyAt('09:00');
Schedule::command('history:risk-alerts')->dailyAt('09:00');
Schedule::command('sessions:prune')->hourly();
