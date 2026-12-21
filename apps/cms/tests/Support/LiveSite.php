<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\LegalPage;
use Database\Seeders\ContentSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the live site (roles, users, settings and every content row) for the current test.
 *
 * The seeders run once per test process; their rows are kept in memory and written back for every later
 * test, which is much faster than parsing the contract fixtures again. RefreshDatabase still rolls each
 * test back, so a test that changes the rows never affects the next one (ADR-0005).
 */
function seedLiveSite(): void
{
    /** @var array<string, list<array<string, mixed>>>|null $snapshot */
    static $snapshot = null;

    if ($snapshot === null) {
        $before = liveSiteRowCounts();

        foreach ([RoleSeeder::class, UserSeeder::class, SettingsSeeder::class, ContentSeeder::class] as $seeder) {
            app($seeder)->setContainer(app())->__invoke();
        }

        $snapshot = [];
        foreach (liveSiteRowCounts() as $table => $count) {
            if ($count !== $before[$table]) {
                $snapshot[$table] = DB::table($table)->get()->map(fn (object $row): array => (array) $row)->all();
            }
        }

        return;
    }

    Schema::withoutForeignKeyConstraints(function () use ($snapshot): void {
        foreach ($snapshot as $table => $rows) {
            DB::table($table)->delete();
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }
    });

    app(PermissionRegistrar::class)->forgetCachedPermissions();
}

/**
 * @return array<string, int>
 */
function liveSiteRowCounts(): array
{
    $counts = [];
    foreach (Schema::getTableListing(schemaQualified: false) as $table) {
        if ($table !== 'migrations') {
            $counts[$table] = DB::table($table)->count();
        }
    }

    return $counts;
}

/** Legal pages seed as Draft; the fixtures show them live, so publish them as a test state (D12). */
function publishSeededLegalPages(): void
{
    LegalPage::query()->get()->each(fn (LegalPage $page) => $page->forceFill([
        'status' => ContentStatus::Published,
        'published' => $page->draft,
        'published_at' => now(),
    ])->save());
}
