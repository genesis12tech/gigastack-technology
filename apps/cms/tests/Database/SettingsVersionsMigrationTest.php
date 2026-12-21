<?php

use App\Domain\Settings\Enums\SettingsStatus;
use App\Domain\Settings\Models\SiteSettingsVersion;
use Illuminate\Support\Facades\DB;

/*
| C7 (FR-C15): versions stored before the status column become one published (the newest) and the
| rest archived. Runs outside RefreshDatabase because it changes the schema.
*/

beforeEach(function () {
    $this->artisan('migrate');
    DB::table('site_settings_versions')->delete();
    $this->migration = require database_path('migrations/2026_12_16_100000_add_status_to_site_settings_versions.php');
});

afterEach(function () {
    DB::table('site_settings_versions')->delete();
});

it('marks the newest existing row published and the rest archived', function () {
    $this->migration->down();
    $row = fn (int $version): array => ['id' => (string) str()->ulid(), 'version' => $version, 'data' => json_encode(contractFixture('getSettings/default.json')), 'published_at' => now(), 'created_at' => now(), 'updated_at' => now()];
    DB::table('site_settings_versions')->insert([$row(1), $row(2)]);

    $this->migration->up();

    expect(SiteSettingsVersion::query()->orderBy('version')->pluck('status')->all())
        ->toBe([SettingsStatus::Archived, SettingsStatus::Published])
        ->and(SiteSettingsVersion::query()->where('version', 2)->first()->settings()->brand->name)->toBe('Gigastack Technology');
});
