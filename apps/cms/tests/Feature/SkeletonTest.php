<?php

use Illuminate\Support\Facades\DB;

it('boots and answers the health check', function () {
    $this->get('/up')->assertOk();
});

it('runs migrations on a utf8mb4_unicode_ci database', function () {
    $collation = DB::connection()->getConfig('collation');

    expect($collation)->toBe('utf8mb4_unicode_ci')
        ->and(DB::table('migrations')->count())->toBeGreaterThan(0);
});

it('stores times in UTC and displays them in Asia/Kolkata', function () {
    expect(config('app.timezone'))->toBe('UTC')
        ->and(config('app.display_timezone'))->toBe('Asia/Kolkata');
});
