<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;

/*
| References are handed out by separate PHP processes at once, as web requests would be (FR-C12). This
| runs outside RefreshDatabase's transaction so the processes see the same committed row.
*/

beforeEach(function () {
    $this->artisan('migrate');
    DB::table('sequences')->where('name', 'leads')->update(['value' => 0]);
});

afterEach(function () {
    DB::table('sequences')->where('name', 'leads')->update(['value' => 0]);
});

it('gives distinct consecutive references under concurrency', function () {
    $connection = config('database.connections.'.config('database.default'));
    $env = [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => (string) config('database.default'),
        'DB_HOST' => (string) $connection['host'],
        'DB_PORT' => (string) $connection['port'],
        'DB_DATABASE' => (string) $connection['database'],
        'DB_USERNAME' => (string) $connection['username'],
        'DB_PASSWORD' => (string) $connection['password'],
    ];
    $code = 'for ($i = 0; $i < 25; $i++) { echo app(App\Domain\Leads\Actions\NextLeadReference::class)->handle(), PHP_EOL; }';

    $results = Process::pool(function ($pool) use ($env, $code) {
        foreach (range(1, 4) as $n) {
            $pool->path(base_path())->env($env)->timeout(120)->command([PHP_BINARY, 'artisan', 'tinker', '--execute', $code]);
        }
    })->start()->wait();

    $references = [];
    foreach ($results as $result) {
        expect($result->successful())->toBeTrue($result->errorOutput());
        preg_match_all('/LD-\d{4,}/', $result->output(), $match);
        $references = [...$references, ...$match[0]];
    }
    sort($references);

    expect($references)->toBe(array_map(fn (int $n): string => sprintf('LD-%04d', $n), range(1, 100)));
});
