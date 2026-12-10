<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * C1 step 5: every migration runs down and up again cleanly, on MySQL 8.4 and on MariaDB (CI runs
 * this suite on both). DDL commits implicitly, so these tests run outside RefreshDatabase and leave
 * the schema fully migrated.
 */

/**
 * Every table with its columns (name, type, nullable, default, collation) and indexes.
 *
 * @return array<string, array{columns: array<int, array<string, mixed>>, indexes: array<int, array<string, mixed>>}>
 */
function schemaSnapshot(): array
{
    $snapshot = [];
    foreach (tablesInDatabase() as $table) {
        if ($table === 'migrations') {
            continue;
        }
        $snapshot[$table] = [
            'columns' => collect(Schema::getColumns($table))
                ->map(fn (array $c) => array_intersect_key($c, array_flip(['name', 'type', 'nullable', 'default', 'collation', 'auto_increment'])))
                ->sortBy('name')->values()->all(),
            'indexes' => collect(Schema::getIndexes($table))->sortBy('name')->values()->all(),
        ];
    }
    ksort($snapshot);

    return $snapshot;
}

/**
 * The tables of the test database only (the listing otherwise spans every schema the user can see).
 *
 * @return list<string>
 */
function tablesInDatabase(): array
{
    return Schema::getTableListing(DB::connection()->getDatabaseName(), schemaQualified: false);
}

/**
 * @return list<string>
 */
function migrationNames(): array
{
    return collect(File::files(database_path('migrations')))
        ->map(fn (SplFileInfo $file) => $file->getBasename('.php'))
        ->sort()->values()->all();
}

beforeEach(function () {
    Artisan::call('migrate:fresh', ['--force' => true]);
});

afterEach(function () {
    Artisan::call('migrate', ['--force' => true]);
});

it('rolls every migration back and runs it again, leaving the same schema', function () {
    $before = schemaSnapshot();

    Artisan::call('migrate:reset', ['--force' => true]);

    expect(tablesInDatabase())->toBe(['migrations'])
        ->and(DB::table('migrations')->count())->toBe(0);

    Artisan::call('migrate', ['--force' => true]);

    expect(schemaSnapshot())->toEqual($before)
        ->and(DB::table('migrations')->pluck('migration')->sort()->values()->all())->toBe(migrationNames());
});

it('rolls back one migration at a time, each removing only what it added', function () {
    $names = migrationNames();
    $tables = count(schemaSnapshot());

    foreach (array_reverse($names) as $name) {
        Artisan::call('migrate:rollback', ['--step' => 1, '--force' => true]);

        expect(DB::table('migrations')->where('migration', $name)->exists())->toBeFalse("{$name} is still recorded");
        $left = count(schemaSnapshot());
        expect($left)->toBeLessThanOrEqual($tables, "{$name} added tables on the way down");
        $tables = $left;
    }

    expect(tablesInDatabase())->toBe(['migrations']);

    foreach ($names as $name) {
        Artisan::call('migrate', ['--step' => true, '--force' => true]);
    }

    expect(DB::table('migrations')->count())->toBe(count($names));
});

it('removes the sign-in columns from users on the way down and adds them back', function () {
    Artisan::call('migrate:rollback', ['--path' => 'database/migrations/2026_12_10_100000_add_sign_in_columns_to_users_table.php', '--force' => true]);

    expect(Schema::hasColumns('users', ['disabled_at', 'last_sign_in_at']))->toBeFalse()
        ->and(Schema::hasTable('users'))->toBeTrue();

    Artisan::call('migrate', ['--force' => true]);

    expect(Schema::hasColumns('users', ['disabled_at', 'last_sign_in_at']))->toBeTrue();
});
