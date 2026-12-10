<?php

use Illuminate\Support\Facades\Schema;

/**
 * C1: the domain tables. ULID keys, utf8mb4_unicode_ci, and the users columns the sign-in and users
 * screens need. Runs on MySQL 8.4 locally and on MySQL and MariaDB in CI.
 */
dataset('domain tables', [
    'pages', 'legal_pages', 'services', 'sub_services', 'case_studies', 'insights', 'redirects', 'leads',
    'lead_notes', 'content_revisions', 'site_settings_versions', 'media_assets', 'media_usages',
]);

it('creates :dataset with utf8mb4_unicode_ci', function (string $table) {
    $found = collect(Schema::getTables())->firstWhere('name', $table);

    expect($found)->not->toBeNull()
        ->and($found['collation'])->toBe('utf8mb4_unicode_ci');
})->with('domain tables');

it('keys :dataset by a 26-character ULID', function (string $table) {
    $primary = collect(Schema::getIndexes($table))->firstWhere('primary', true);
    $id = collect(Schema::getColumns($table))->firstWhere('name', 'id');

    expect($primary['columns'])->toBe(['id'])
        ->and($id['type'])->toBe('char(26)')
        ->and($id['auto_increment'])->toBeFalse();
})->with('domain tables');

it('gives users disabled_at and last_sign_in_at, both nullable timestamps', function () {
    $columns = collect(Schema::getColumns('users'))->keyBy('name');

    foreach (['disabled_at', 'last_sign_in_at'] as $name) {
        expect($columns->get($name))->not->toBeNull()
            ->and($columns[$name]['type_name'])->toBe('timestamp')
            ->and($columns[$name]['nullable'])->toBeTrue();
    }
});

it('gives the publishable tables the draft and published columns', function (string $table) {
    $columns = collect(Schema::getColumns($table))->keyBy('name');

    expect($columns->keys()->all())->toContain('status', 'draft', 'published', 'published_at', 'published_by')
        ->and($columns['draft']['nullable'])->toBeFalse()
        ->and($columns['published']['nullable'])->toBeTrue();
})->with(['pages', 'legal_pages', 'services', 'sub_services', 'case_studies', 'insights']);
