<?php

namespace App\Providers;

use App\Observers\FirestoreMirrorObserver;
use App\Services\FirestoreMirror;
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

        foreach (FirestoreMirror::MODELS as $model) {
            $model::observe(FirestoreMirrorObserver::class);
        }
    }
}
