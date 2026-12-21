<?php

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Settings\Actions\ExportSettings;
use App\Domain\Settings\Actions\ImportSettings;
use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Exceptions\SettingsImportFailed;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Livewire\Settings\SiteSettingsEditor;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role as RoleModel;

/*
| Site Settings › Backup & move (reference/cms site-settings, FR-C15): export the draft as JSON without uploaded
| files or custom scripts; import checks the file first and puts it into the draft for review.
*/

beforeEach(function () {
    $this->seed([RoleSeeder::class, SettingsSeeder::class]);
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie']), fn (User $u) => $u->assignRole(Role::Administrator->value))->fresh();
});

function exported(array $changes = []): array
{
    return app(ExportSettings::class)->handle(SiteSettingsData::from(settingsForm($changes)), test()->admin);
}

/** @return list<string> */
function importErrors(string $json, ?User $by = null): array
{
    try {
        app(ImportSettings::class)->handle($json, $by ?? test()->admin);
    } catch (SettingsImportFailed $e) {
        return $e->errors;
    }

    throw new RuntimeException('The import was not refused.');
}

it('export leaves out media and scripts', function () {
    $document = exported(['integr.head' => '<script src="https://chat.example.com/w.js"></script>', 'integr.body' => '<noscript>x</noscript>', 'adv.css' => '.a{}']);

    expect($document['format'])->toBe('gigastack-technology-site-settings')
        ->and($document['version'])->toBe(1)
        ->and($document['exportedBy'])->toBe('Stephanie')
        ->and($document['settings'])->not->toHaveKey('files')
        ->and($document['settings']['integr'])->not->toHaveKeys(['head', 'body'])
        ->and($document['settings']['adv']['css'])->toBe('.a{}')
        ->and(Activity::query()->where('log_name', 'settings')->latest('id')->value('description'))->toBe('Settings exported by Stephanie');
});

it('export then import round-trips into the draft', function () {
    $json = json_encode(exported(['brand.name' => 'Gigastack Exported', 'footer.desc' => 'Exported footer']));
    SiteSettingsVersion::currentDraft()->update(['data' => settingsForm(['brand.name' => 'Something else'])]);

    $draft = app(ImportSettings::class)->handle($json, $this->admin);

    expect($draft->settings()->brand->name)->toBe('Gigastack Exported')
        ->and($draft->settings()->footer->desc)->toBe('Exported footer')
        ->and(Activity::query()->where('log_name', 'settings')->latest('id')->value('description'))->toBe('Imported settings into the draft by Stephanie');
});

it('import refuses invalid JSON', function () {
    expect(importErrors('{"format": '))->toBe(['It isn’t valid JSON.']);
});

it('import refuses a wrong format and a newer version', function () {
    expect(importErrors(json_encode(['format' => 'something-else', 'version' => 1, 'settings' => []])))->toBe(['It wasn’t exported from Gigastack Technology Site Settings.'])
        ->and(importErrors(json_encode(['format' => 'gigastack-technology-site-settings', 'version' => 2, 'settings' => []])))->toBe(['This file was made by a newer version of the CMS.']);
});

it('import refuses files over 1 MB', function () {
    $document = exported();
    $document['padding'] = str_repeat('x', 1024 * 1024);

    expect(importErrors(json_encode($document)))->toBe(['This file is over 1 MB. Settings files are much smaller — check you picked the right one.']);
});

it('import refuses media or script keys and names the key', function (string $key, mixed $value) {
    $document = exported();
    data_set($document['settings'], $key, $value);

    expect(importErrors(json_encode($document)))->toBe(['Settings files can’t include uploaded files or custom scripts. Remove “'.$key.'” and try again.']);
})->with([
    'files' => ['files', ['logo' => ['url' => 'https://evil.example.com/x.png']]],
    'head script' => ['integr.head', '<script src="https://evil.example.com/x.js"></script>'],
    'body script' => ['integr.body', '<script>alert(1)</script>'],
]);

it('import lists field errors as "{Tab} · {Field}: {message}"', function () {
    $document = exported();
    $document['settings']['header']['announceStyle'] = 'neon';
    $document['settings']['menu'][0]['children'] = 'none';

    expect(importErrors(json_encode($document)))->toBe([
        'Header & navigation · announceStyle: The selected header.announce style is invalid.',
        'Header & navigation · menu.0.children: The menu.0.children field must be an array.',
    ]);
});

it('import refuses a colour that isn’t hex, in the reference’s words', function () {
    $document = exported();
    $document['settings']['theme']['primary'] = 'purple';
    $document['settings']['footer'] = 'plain';

    expect(importErrors(json_encode($document)))->toBe([
        '“footer” is in the wrong format.',
        'Theme colour “primary” isn’t a valid hex colour (purple).',
    ]);
});

it('import keeps the draft’s media and scripts', function () {
    $draft = SiteSettingsVersion::currentDraft();
    $draft->update(['data' => settingsForm(['integr.head' => '<script src="https://keep.example.com/a.js"></script>'])]);
    $logo = $draft->fresh()->settings()->files->logo?->url;

    app(ImportSettings::class)->handle(json_encode(exported(['brand.name' => 'Gigastack Imported'])), $this->admin);

    $settings = SiteSettingsVersion::currentDraft()->settings();
    expect($settings->brand->name)->toBe('Gigastack Imported')
        ->and($settings->integr->head)->toBe('<script src="https://keep.example.com/a.js"></script>')
        ->and($settings->files->logo?->url)->toBe($logo);
});

it('import by a non-code Administrator keeps the draft’s CSS and overrides', function () {
    $document = exported(['adv.css' => '.imported{}', 'adv.oLink' => '#5B00A0', 'brand.name' => 'Gigastack Imported']);
    RoleModel::findByName(Role::Administrator->value, 'web')->revokePermissionTo(Permission::ManageCode->value);
    $before = SiteSettingsVersion::currentDraft()->settings();

    app(ImportSettings::class)->handle(json_encode($document), $this->admin->fresh());

    $settings = SiteSettingsVersion::currentDraft()->settings();
    expect($settings->brand->name)->toBe('Gigastack Imported')
        ->and($settings->adv->css)->toBe($before->adv->css)
        ->and($settings->adv->oLink)->toBe($before->adv->oLink);
});

it('the screen imports a file and returns the new draft, or the reasons', function () {
    $this->actingAs($this->admin);

    Livewire::test(SiteSettingsEditor::class)
        ->call('import', json_encode(exported(['brand.name' => 'Gigastack Imported'])), 'site.json')
        ->assertReturned(fn (array $r): bool => $r['ok'] === true && $r['form']['brand']['name'] === 'Gigastack Imported')
        ->call('import', 'nope', 'site.json')
        ->assertReturned(fn (array $r): bool => $r['ok'] === false && $r['errors'] === ['It isn’t valid JSON.']);
});

it('only Administrators can export, import or restore', function (Role $role) {
    $user = tap(User::factory()->create(), fn (User $u) => $u->assignRole($role->value));
    $json = json_encode(exported());

    expect(fn () => app(ExportSettings::class)->handle(SiteSettingsVersion::currentDraft()->settings(), $user))->toThrow(AuthorizationException::class)
        ->and(fn () => app(ImportSettings::class)->handle($json, $user))->toThrow(AuthorizationException::class);
})->with([Role::ContentEditor, Role::LeadManager]);
