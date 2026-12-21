<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Identity\Enums\Role;
use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Livewire\Settings\SiteSettingsEditor;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;
use Livewire\Livewire;

/*
| Site Settings › Header & menu, Footer, Homepage & layout (reference/cms site-settings, FR-C15): the limits the
| builders show on screen hold on the server too, and the shapes they edit are kept. Dragging, the arrows and the
| preview are in tests/Browser/Settings.
*/

beforeEach(function () {
    $this->seed([RoleSeeder::class, SettingsSeeder::class]);
    $this->actingAs(tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::Administrator->value)));
});

/** Saves $form as the draft and returns what save() answered. */
function saveSettings(array $form): array
{
    return Livewire::test(SiteSettingsEditor::class)
        ->call('save', $form, SiteSettingsVersion::currentDraft()->revision)
        ->effects['returns'][0];
}

function menuItem(string $id, array $children = [], array $extra = []): array
{
    return ['id' => $id, 'label' => 'Item '.$id, 'url' => '/'.$id, 'visible' => true, 'newTab' => false, 'display' => 'link', 'cols' => '3', 'children' => $children, ...$extra];
}

function menuLink(string $id): array
{
    return ['id' => $id, 'label' => 'Link '.$id, 'url' => '/'.$id, 'visible' => true, 'newTab' => false, 'desc' => '', 'links' => []];
}

it('refuses an eighth top menu item', function () {
    $form = settingsForm();
    $form['menu'] = array_map(fn (int $i): array => menuItem('m'.$i), range(1, 8));

    expect(saveSettings($form))->toMatchArray(['ok' => false])
        ->and(SiteSettingsVersion::currentDraft()->settings()->menu)->not->toHaveCount(8);

    $form['menu'] = array_slice($form['menu'], 0, 7);
    expect(saveSettings($form))->toMatchArray(['ok' => true])
        ->and(SiteSettingsVersion::currentDraft()->settings()->menu)->toHaveCount(7);
});

it('refuses a thirteenth link in one dropdown', function () {
    $form = settingsForm();
    $form['menu'] = [menuItem('m1', array_map(fn (int $i): array => menuLink('l'.$i), range(1, 13)))];

    expect(saveSettings($form))->toMatchArray(['ok' => false]);

    $form['menu'][0]['children'] = array_slice($form['menu'][0]['children'], 0, 12);
    expect(saveSettings($form))->toMatchArray(['ok' => true]);
});

it('refuses a fifth footer column and a ninth link in a column', function () {
    $column = fn (int $i, int $links = 1): array => ['id' => 'c'.$i, 'heading' => 'Column '.$i, 'links' => array_fill(0, $links, ['label' => 'A link', 'url' => '/a'])];

    $form = settingsForm();
    $form['footer']['cols'] = array_map($column, range(1, 5));
    expect(saveSettings($form))->toMatchArray(['ok' => false]);

    $form['footer']['cols'] = [$column(1, 9)];
    expect(saveSettings($form))->toMatchArray(['ok' => false]);

    $form['footer']['cols'] = [...array_map($column, range(1, 3)), $column(4, 8)];
    expect(saveSettings($form))->toMatchArray(['ok' => true])
        ->and(SiteSettingsVersion::currentDraft()->settings()->footer->cols)->toHaveCount(4);
});

it('keeps an item’s sub-items with it when the menu is reordered', function () {
    $form = settingsForm();
    $form['menu'] = [menuItem('a', [menuLink('a1'), menuLink('a2')]), menuItem('b'), menuItem('c', [menuLink('c1')])];
    saveSettings($form);

    $form['menu'] = [$form['menu'][2], $form['menu'][0], $form['menu'][1]];
    saveSettings($form);

    $menu = SiteSettingsVersion::currentDraft()->settings()->menu;
    expect(array_map(fn ($item): string => $item->id, $menu))->toBe(['c', 'a', 'b'])
        ->and(array_map(fn ($link): string => $link->id, $menu[0]->children))->toBe(['c1'])
        ->and(array_map(fn ($link): string => $link->id, $menu[1]->children))->toBe(['a1', 'a2']);
});

it('stores the mega menu switch and its column count', function () {
    $form = settingsForm();
    $form['menu'] = [menuItem('m1', [menuLink('l1')], ['display' => 'mega', 'cols' => '4'])];

    expect(saveSettings($form))->toMatchArray(['ok' => true]);
    $item = SiteSettingsVersion::currentDraft()->settings()->menu[0];
    expect($item->display)->toBe('mega')->and($item->cols)->toBe('4');

    $form['menu'][0]['cols'] = '5';
    expect(saveSettings($form))->toMatchArray(['ok' => false]);
    $form['menu'][0]['display'] = 'columns';
    $form['menu'][0]['cols'] = '3';
    expect(saveSettings($form))->toMatchArray(['ok' => false]);
});

it('reads a stored menu item without a column count as 3 columns', function () {
    $data = SiteSettingsVersion::currentDraft()->settings()->toArray();
    $data['menu'] = [menuItem('m1')];
    unset($data['menu'][0]['cols']);

    expect(SiteSettingsData::readStored($data)->menu[0]->cols)->toBe('3');
});

it('shows a legal page that is not Published as "Page not created yet", with its switch off limits', function () {
    LegalPage::query()->updateOrCreate(['slug' => 'privacy-policy'], ['title' => 'Privacy Policy', 'status' => ContentStatus::Published, 'draft' => [], 'published' => []]);
    LegalPage::query()->updateOrCreate(['slug' => 'terms'], ['title' => 'Terms & Conditions', 'status' => ContentStatus::Draft, 'draft' => [], 'published' => null]);
    LegalPage::query()->where('slug', 'cookie-policy')->delete();

    $html = $this->get(route('settings.edit'))->assertOk()->getContent();

    expect($html)->toMatch('~<label class="check"><input type="checkbox" x-model="form\.footer\.privacy" data-key="footer\.privacy"><span>Privacy Policy</span></label>~')
        ->toMatch('~<label class="check"><input type="checkbox" x-model="form\.footer\.terms" data-key="footer\.terms" disabled><span>Terms &amp; Conditions</span><span class="tag tag-muted">Page not created yet</span></label>~')
        ->toMatch('~<label class="check"><input type="checkbox" x-model="form\.footer\.cookies" data-key="footer\.cookies" disabled><span>Cookie Policy</span><span class="tag tag-muted">Page not created yet</span></label>~');
});

it('saves the homepage sections in their new order, hidden and with a new background', function () {
    $form = settingsForm();
    $sections = $form['home']['sections'];
    $sections = [...array_reverse($sections)];
    $sections[0]['visible'] = false;
    $sections[1]['bg'] = 'dark';
    $form['home']['sections'] = $sections;

    expect(saveSettings($form))->toMatchArray(['ok' => true]);
    $saved = SiteSettingsVersion::currentDraft()->settings()->home->sections;
    expect(array_map(fn ($s): string => $s->key, $saved))->toBe(array_column($sections, 'key'))
        ->and($saved[0]->visible)->toBeFalse()
        ->and($saved[1]->bg)->toBe('dark');

    $form['home']['sections'][1]['bg'] = 'neon';
    expect(saveSettings($form))->toMatchArray(['ok' => false]);
});
