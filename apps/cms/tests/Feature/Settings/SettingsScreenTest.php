<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsDefaults;
use App\Livewire\Settings\SiteSettingsEditor;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;
use Livewire\Livewire;

/*
| Site Settings (reference/cms site-settings, FR-C15, FR-C16): the screen, saving the draft and resetting a tab.
| What happens while typing (the preview, the checks) is in tests/Browser/Settings.
*/

beforeEach(function () {
    $this->seed([RoleSeeder::class, SettingsSeeder::class]);
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie']), fn (User $user) => $user->assignRole(Role::Administrator->value));
    $this->actingAs($this->admin);
});

/** The browser's form: the stored draft with $changes applied (dot keys). */
function settingsForm(array $changes = []): array
{
    $form = SiteSettingsVersion::currentDraft()->settings()->toArray();
    foreach ($changes as $key => $value) {
        data_set($form, $key, $value);
    }

    return $form;
}

it('shows administrators the settings screen with all 12 tabs in the sidebar, in reference order', function () {
    $this->get(route('settings.edit'))->assertOk()
        ->assertSee('Site settings')
        ->assertSeeInOrder(['Theme &amp; colours', 'Branding &amp; type', 'Header &amp; menu', 'Footer', 'Homepage &amp; layout', 'Buttons &amp; forms', 'Contact &amp; social', 'SEO &amp; metadata', 'Integrations', 'Status &amp; privacy', 'Advanced', 'History &amp; backups'], false)
        ->assertSeeInOrder(['Theme &amp; colours', 'Palette', 'Brand colours', 'Surfaces &amp; text', 'Contrast check', 'Dark mode'], false)
        ->assertSee(['Showing the live settings', 'Desktop', 'Tablet', 'Mobile', 'Save draft', 'Publish']);
});

it('gives content editors and lead managers the restricted page', function (Role $role) {
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole($role->value)));

    $this->get(route('settings.edit'))->assertForbidden();
})->with([Role::ContentEditor, Role::LeadManager]);

it('saves a theme colour into the draft and leaves the published version alone', function () {
    $draft = SiteSettingsVersion::currentDraft();

    Livewire::test(SiteSettingsEditor::class)
        ->call('save', settingsForm(['theme.primary' => '#7400BD', 'theme.palette' => 'custom']), $draft->revision)
        ->assertReturned(['ok' => true, 'revision' => $draft->revision + 1]);

    expect(SiteSettingsVersion::currentDraft()->settings()->theme->primary)->toBe('#7400BD')
        ->and(SiteSettingsVersion::currentPublished()->settings()->theme->primary)->toBe('#9601EF');
});

it('refuses a save from a screen someone else has saved since', function () {
    $draft = SiteSettingsVersion::currentDraft();
    Livewire::test(SiteSettingsEditor::class)->call('save', settingsForm(['theme.primary' => '#7400BD']), $draft->revision);

    Livewire::test(SiteSettingsEditor::class)
        ->call('save', settingsForm(['theme.primary' => '#111111']), $draft->revision)
        ->assertReturned(['ok' => false, 'message' => 'Someone else changed these settings. Reload to see their changes.']);

    expect(SiteSettingsVersion::currentDraft()->settings()->theme->primary)->toBe('#7400BD');
});

it('resets the brand tab to the defaults', function () {
    $draft = SiteSettingsVersion::currentDraft();
    Livewire::test(SiteSettingsEditor::class)->call('save', settingsForm(['brand.name' => 'Something else', 'brand.h1d' => 60, 'theme.primary' => '#7400BD']), $draft->revision);

    Livewire::test(SiteSettingsEditor::class)->call('resetTab', 'brand')
        ->assertReturned(fn (array $r): bool => $r['ok'] && $r['defaults']['values']['brand'] == SettingsDefaults::draft()->brand->toArray());

    $settings = SiteSettingsVersion::currentDraft()->settings();
    expect($settings->brand->toArray())->toEqual(SettingsDefaults::draft()->brand->toArray())
        ->and($settings->theme->primary)->toBe('#7400BD');
});

it('lists the reference contrast rows with their ratios', function () {
    $this->get(route('settings.edit'))->assertOk()->assertSeeInOrder([
        'Body text on the page', '17.0 : 1', 'AA',
        'Secondary text on cards', '6.0 : 1', 'AA',
        'Button label on Primary', 'White label chosen automatically',
        'Links on cards',
        'Accent words in large headings', 'AA large',
        'Footer text',
    ]);
});

it('saves a draft that fails contrast and shows the failure and the reference note', function () {
    $draft = SiteSettingsVersion::currentDraft();
    Livewire::test(SiteSettingsEditor::class)
        ->call('save', settingsForm(['theme.muted' => '#9A9CA5']), $draft->revision)
        ->assertReturned(fn (array $r): bool => $r['ok']);

    $this->get(route('settings.edit'))->assertOk()
        ->assertSeeInOrder(['Secondary text on cards', '2.7 : 1', 'Fails'])
        ->assertSee('Settings that fail can be saved as a draft but not published.');
});

it('discards the draft back to the live settings', function () {
    $draft = SiteSettingsVersion::currentDraft();
    Livewire::test(SiteSettingsEditor::class)->call('save', settingsForm(['theme.primary' => '#7400BD']), $draft->revision);

    Livewire::test(SiteSettingsEditor::class)->call('discard', $draft->revision + 1)->assertReturned(fn (array $r): bool => $r['ok']);

    expect(SiteSettingsVersion::currentDraft()->settings()->toArray())->toEqual(SiteSettingsVersion::currentPublished()->settings()->toArray());
});
