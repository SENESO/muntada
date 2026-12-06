<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Group promotions run every hour, the way a forum's cron-based promotion does.
Schedule::command('forum:promote')->hourly();
Schedule::command('forum:trophies')->hourly();
Schedule::command('forum:expire-bans')->everyFiveMinutes();
Schedule::command('forum:expire-warnings')->hourly();
