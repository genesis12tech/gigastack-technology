<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Removed library images can be restored for 30 seconds; after that their files are deleted (FR-C08).
*/
Schedule::command('media:purge')->everyMinute()->withoutOverlapping();
