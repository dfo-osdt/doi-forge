<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| The activity log keeps a year of entries (config/activitylog.php, clean_after_days):
| enough for two six-month account reviews (AC-02, AU-11). Without --force the command
| waits for a confirmation in production that a scheduled run never gives.
*/
Schedule::command('activitylog:clean --force')->weekly();
