<?php

use App\Jobs\FetchArticlesJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled Tasks
|--------------------------------------------------------------------------
| news:fetch runs every hour to keep articles fresh.
| You can adjust the frequency: ->hourly(), ->everyThirtyMinutes(), etc.
*/
Schedule::command('news:fetch')
    ->hourly()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/news-fetch.log'));
