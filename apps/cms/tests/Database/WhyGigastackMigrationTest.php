<?php

use Illuminate\Support\Facades\DB;

/*
| W6 (FR-W14, FR-C17): the home page stored before the "Why Gigastack" band gets its heading and 4 points,
| and the draft and published Site settings get the section after Services. Archived versions keep their
| list. Runs outside RefreshDatabase, like the other data migrations.
*/

beforeEach(function () {
    $this->artisan('migrate');
    DB::table('pages')->delete();
    DB::table('site_settings_versions')->delete();
    $this->migration = require database_path('migrations/2026_12_18_100000_add_why_gigastack_to_homepage.php');

    $this->home = contractFixture('getPage/home.json');
    $this->settings = contractFixture('getSettings/default.json');
    $this->oldHome = $this->home;
    unset($this->oldHome['sectionHeads']['why'], $this->oldHome['whyPoints']);
    $this->oldSections = array_values(array_filter($this->settings['homepage']['sections'], fn (array $s): bool => $s['key'] !== 'why'));
    $this->oldSettings = $this->settings;
    $this->oldSettings['homepage']['sections'] = $this->oldSections;
    $editorShape = fn (array $sections): array => array_map(fn (array $s): array => ['key' => $s['key'], 'label' => $s['label'], 'visible' => $s['visible'], 'bg' => $s['background']], $sections);

    DB::table('pages')->insert([
        'id' => (string) str()->ulid(), 'key' => 'home', 'status' => 'published', 'published_at' => now(),
        'draft' => json_encode($this->oldHome), 'published' => json_encode($this->oldHome), 'created_at' => now(), 'updated_at' => now(),
    ]);
    $version = fn (int $n, string $status, array $data, ?array $public): array => [
        'id' => (string) str()->ulid(), 'version' => $n, 'status' => $status, 'draft_key' => $status === 'draft' ? 'draft' : null,
        'data' => json_encode($data), 'public' => $public === null ? null : json_encode($public), 'created_at' => now(), 'updated_at' => now(),
    ];
    DB::table('site_settings_versions')->insert([
        $version(1, 'archived', $this->oldSettings, null),
        $version(2, 'published', $this->oldSettings, ['settings' => $this->oldSettings, 'navigation' => []]),
        $version(3, 'draft', ['home' => ['sections' => $editorShape($this->oldSections)]], null),
    ]);
    $this->editorShape = $editorShape;
});

afterEach(function () {
    DB::table('pages')->delete();
    DB::table('site_settings_versions')->delete();
});

function storedJson(string $table, string $column, string $key, mixed $value): mixed
{
    return json_decode((string) DB::table($table)->where($key, $value)->value($column), true);
}

it('adds the band to the home page and the section to the draft and published settings, once', function () {
    $this->migration->up();
    $this->migration->up();

    expect(storedJson('pages', 'draft', 'key', 'home'))->toEqual($this->home)
        ->and(storedJson('pages', 'published', 'key', 'home'))->toEqual($this->home)
        ->and(storedJson('site_settings_versions', 'data', 'version', 2))->toEqual($this->settings)
        ->and(storedJson('site_settings_versions', 'public', 'version', 2)['settings'])->toEqual($this->settings)
        ->and(storedJson('site_settings_versions', 'data', 'version', 3)['home']['sections'])->toEqual(($this->editorShape)($this->settings['homepage']['sections']))
        ->and(storedJson('site_settings_versions', 'data', 'version', 1))->toEqual($this->oldSettings);
});

it('takes the band out again on the way down', function () {
    $this->migration->up();
    $this->migration->down();

    expect(storedJson('pages', 'draft', 'key', 'home'))->toEqual($this->oldHome)
        ->and(storedJson('pages', 'published', 'key', 'home'))->toEqual($this->oldHome)
        ->and(storedJson('site_settings_versions', 'data', 'version', 2))->toEqual($this->oldSettings)
        ->and(storedJson('site_settings_versions', 'data', 'version', 3)['home']['sections'])->toEqual(($this->editorShape)($this->oldSections));
});
