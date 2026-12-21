<?php

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/**
 * Hostinger runs only `schedule:run` from hPanel cron, so the schedule is the whole operations plan:
 * the queue is drained every minute and the off-server backup runs nightly (PRD Deployment, NFR-10, NFR-11).
 */
function scheduled(string $command): Event
{
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event) => preg_match('/artisan["\x27]? '.preg_quote($command, '/').'( |$)/', (string) $event->command) === 1);

    expect($event)->not->toBeNull("{$command} is not scheduled");

    return $event;
}

it('drains the queue every minute without overlapping', function () {
    $event = scheduled('queue:work');

    expect($event->expression)->toBe('* * * * *')
        ->and($event->command)->toContain('--stop-when-empty')
        ->and($event->withoutOverlapping)->toBeTrue();
});

it('backs up nightly, cleans up before and checks health in the morning, in India time', function () {
    expect(scheduled('backup:run')->expression)->toBe('0 2 * * *')
        ->and(scheduled('backup:run')->timezone)->toBe('Asia/Kolkata')
        ->and(scheduled('backup:clean')->expression)->toBe('30 1 * * *')
        ->and(scheduled('backup:monitor')->expression)->toBe('0 9 * * *');
});

it('backs up the database and the uploads to the private off-server bucket', function () {
    expect(config('backup.backup.destination.disks'))->toBe(['backups'])
        ->and(config('filesystems.disks.backups.driver'))->toBe('s3')
        ->and(config('filesystems.disks.backups.visibility'))->toBe('private')
        ->and(config('backup.backup.source.files.include'))->toBe([storage_path('app/public')])
        ->and(config('backup.backup.source.databases'))->toBe([config('database.default')])
        ->and(config('backup.monitor_backups.0.disks'))->toBe(['backups']);
});

it('mails backup problems to MAIL_FROM_ADDRESS when BACKUP_NOTIFY_EMAIL is left empty, as in .env.example', function (string $value, string $expected) {
    $saved = [$_ENV['BACKUP_NOTIFY_EMAIL'] ?? null, $_SERVER['BACKUP_NOTIFY_EMAIL'] ?? null];
    $_ENV['BACKUP_NOTIFY_EMAIL'] = $_SERVER['BACKUP_NOTIFY_EMAIL'] = $value;

    try {
        $config = require config_path('backup.php');
    } finally {
        [$_ENV['BACKUP_NOTIFY_EMAIL'], $_SERVER['BACKUP_NOTIFY_EMAIL']] = $saved;
    }

    expect($config['notifications']['mail']['to'])->toBe($expected);
})->with([
    'left empty' => ['', (string) env('MAIL_FROM_ADDRESS', 'hello@gigastacktechnology.in')],
    'set' => ['ops@gigastacktechnology.in', 'ops@gigastacktechnology.in'],
]);
