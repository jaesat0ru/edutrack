<?php

namespace App\Providers;

use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        // `php artisan serve` drops TEMP/TMP on Windows, so PHP cannot save uploads.
        ServeCommand::$passthroughVariables = array_values(array_unique(
            array_merge(ServeCommand::$passthroughVariables, ['TEMP', 'TMP'])
        ));
    }
}
