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

/*
| Hostinger has no supervisor: hPanel cron runs schedule:run every minute, and the queue (lead mail,
| revalidation retries) is drained here. The publish itself revalidates right away; this is the retry path.
*/
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=55')
    ->name('queue:drain')
    ->everyMinute()
    ->withoutOverlapping(5)
    ->runInBackground();

/*
| Nightly database and uploads backup to the off-server bucket, then the retention cleanup, and a morning
| health check that mails if the newest backup is older than a day (NFR-10, ADR 0006). India time.
*/
Schedule::command('backup:clean')->dailyAt('01:30')->timezone('Asia/Kolkata')->withoutOverlapping();
Schedule::command('backup:run')->dailyAt('02:00')->timezone('Asia/Kolkata')->withoutOverlapping()->runInBackground();
Schedule::command('backup:monitor')->dailyAt('09:00')->timezone('Asia/Kolkata');
