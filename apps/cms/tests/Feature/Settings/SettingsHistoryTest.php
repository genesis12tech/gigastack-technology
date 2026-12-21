<?php

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Settings\Actions\RestoreSettingsVersion;
use App\Domain\Settings\Enums\SettingsStatus;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsDefaults;
use App\Livewire\Settings\SiteSettingsEditor;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role as RoleModel;

/*
| Site Settings › History & backups (reference/cms site-settings, FR-C15): every published version is kept;
| restoring one copies it into the draft and never publishes. Older shapes (before C7, or missing keys added
| later) restore through the defaults.
*/

beforeEach(function () {
    $this->seed([RoleSeeder::class, SettingsSeeder::class]);
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie']), fn (User $u) => $u->assignRole(Role::Administrator->value))->fresh();
});

/** An archived version holding the defaults with $changes (dot keys). */
function archivedVersion(int $version, array $changes, ?User $by = null, ?Carbon $at = null): SiteSettingsVersion
{
    $data = SettingsDefaults::draft()->toArray();
    foreach ($changes as $key => $value) {
        data_set($data, $key, $value);
    }

    return SiteSettingsVersion::factory()->archived()->create(['version' => $version, 'data' => $data, 'created_by' => $by?->id, 'published_at' => $at ?? now()]);
}

it('published versions list newest first with who and when', function () {
    $neha = User::factory()->create(['name' => 'Neha Das']);
    archivedVersion(0, ['footer.desc' => 'Older footer'], $neha, Carbon::parse('2026-10-28 10:35', 'UTC'));
    SiteSettingsVersion::currentPublished()->update(['created_by' => $this->admin->id, 'published_at' => Carbon::parse('2026-11-06 05:50', 'UTC')]);
    SiteSettingsVersion::currentDraft();
    $this->actingAs($this->admin);

    $versions = Livewire::test(SiteSettingsEditor::class)->viewData('versions');

    expect($versions)->toHaveCount(2)
        ->and($versions[0])->toMatchArray(['n' => 1, 'who' => 'Stephanie', 'when' => '6 Nov 2026, 11:20', 'live' => true])
        ->and($versions[1])->toMatchArray(['n' => 0, 'who' => 'Neha Das', 'when' => '28 Oct 2026, 16:05', 'live' => false, 'what' => 'Footer']);
});

it('restore copies a version into the draft and does not publish', function () {
    $old = archivedVersion(0, ['brand.name' => 'Gigastack Old']);

    $draft = app(RestoreSettingsVersion::class)->handle($old, $this->admin);

    expect($draft->status)->toBe(SettingsStatus::Draft)
        ->and($draft->settings()->brand->name)->toBe('Gigastack Old')
        ->and(SiteSettingsVersion::currentPublished()->settings()->brand->name)->toBe('Gigastack Technology')
        ->and(SiteSettingsVersion::currentPublished()->version)->toBe(1)
        ->and($old->fresh()->status)->toBe(SettingsStatus::Archived)
        ->and(Activity::query()->where('log_name', 'settings')->latest('id')->value('description'))->toBe('Restored version 0 into the draft by Stephanie');
});

it('restoring a legacy contract-shaped version works', function () {
    $legacy = contractFixture('getSettings/default.json');
    $legacy['brand']['name'] = 'Gigastack Legacy';
    unset($legacy['brand']['colors']['accent']);
    $old = SiteSettingsVersion::factory()->archived()->create(['version' => 0, 'data' => $legacy]);

    $draft = app(RestoreSettingsVersion::class)->handle($old, $this->admin);

    expect($draft->settings()->brand->name)->toBe('Gigastack Legacy')
        ->and($draft->settings()->theme->accent)->toBe(SettingsDefaults::draft()->theme->accent);
});

it('restores a version missing keys added later, from the defaults', function () {
    $old = SiteSettingsVersion::factory()->archived()->create(['version' => 0, 'data' => ['brand' => ['name' => 'Gigastack Sparse']]]);

    $draft = app(RestoreSettingsVersion::class)->handle($old, $this->admin);

    expect($draft->settings()->brand->name)->toBe('Gigastack Sparse')
        ->and($draft->settings()->comp->tooltip)->toBe(SettingsDefaults::draft()->comp->tooltip);
});

it('restore by a non-code Administrator keeps the draft’s scripts and CSS', function () {
    RoleModel::findByName(Role::Administrator->value, 'web')->revokePermissionTo(Permission::ManageCode->value);
    $admin = $this->admin->fresh();
    $old = archivedVersion(0, ['brand.name' => 'Gigastack Old', 'integr.head' => '<script src="https://old.example.com/a.js"></script>', 'adv.css' => '.old{}', 'adv.oLink' => '#5B00A0']);

    $this->actingAs($admin);
    Livewire::test(SiteSettingsEditor::class)->call('restore', $old->id)
        ->assertReturned(fn (array $r): bool => $r['ok'] === true && $r['keptCode'] === true
            && $r['message'] === 'v0 restored into the draft. Review it, then publish. Custom scripts and CSS need the “manage code” permission. Ask an Administrator.');

    $draft = SiteSettingsVersion::currentDraft()->settings();
    expect($draft->brand->name)->toBe('Gigastack Old')
        ->and($draft->integr->head)->toBe(SettingsDefaults::draft()->integr->head)
        ->and($draft->adv->css)->toBe(SettingsDefaults::draft()->adv->css)
        ->and($draft->adv->oLink)->toBe(SettingsDefaults::draft()->adv->oLink);
});

it('the screen restores a version and returns the new draft', function () {
    $old = archivedVersion(0, ['brand.name' => 'Gigastack Old']);
    $this->actingAs($this->admin);

    Livewire::test(SiteSettingsEditor::class)->call('restore', $old->id)
        ->assertReturned(fn (array $r): bool => $r['ok'] === true && $r['keptCode'] === false
            && $r['form']['brand']['name'] === 'Gigastack Old'
            && $r['message'] === 'v0 restored into the draft. Review it, then publish.'
            && $r['revision'] === SiteSettingsVersion::currentDraft()->revision);
});

it('the draft can’t be restored as a version', function () {
    $this->actingAs($this->admin);

    Livewire::test(SiteSettingsEditor::class)->call('restore', SiteSettingsVersion::currentDraft()->id)->assertNotFound();
});

it('draft activity lists the latest 20 entries', function () {
    foreach (range(1, 25) as $i) {
        activity('settings')->causedBy($this->admin)->log('Entry '.$i);
    }
    activity('content')->log('Not a settings entry');
    $this->actingAs($this->admin);

    $activity = Livewire::test(SiteSettingsEditor::class)->viewData('activity');

    expect($activity)->toHaveCount(20)
        ->and($activity[0]['t'])->toBe('Entry 25')
        ->and($activity[19]['t'])->toBe('Entry 6');
});

it('only Administrators can restore', function (Role $role) {
    $user = tap(User::factory()->create(), fn (User $u) => $u->assignRole($role->value));
    $old = archivedVersion(0, ['brand.name' => 'Gigastack Old']);

    expect(fn () => app(RestoreSettingsVersion::class)->handle($old, $user))->toThrow(AuthorizationException::class);
})->with([Role::ContentEditor, Role::LeadManager]);
