<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Account events are kept for five years and DOI events for good (config/activitylog.php,
| CleanExpiredActivityLogAction, AU-11). Without --force the command
| waits for a confirmation in production that a scheduled run never gives.
*/
Schedule::command('activitylog:clean --force')->weekly();
