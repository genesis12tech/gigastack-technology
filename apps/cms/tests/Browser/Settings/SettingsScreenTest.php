<?php

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Identity\Enums\ThemePreference;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsDefaults;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;

/**
 * C7 in a real browser: reference/cms site-settings. The draft lives in the page while you type, so the
 * preview and the contrast table follow each change without a request to the server.
 */
/** Pest drops the #fragment from visit(), so the tab is opened the way the sidebar opens it: by the hash. */
function settingsTab(string $tab): mixed
{
    $page = visit('/settings')->resize(1440, 1024);
    $page->script("location.hash = '#".$tab."'");

    return $page->assertVisible('#sec-'.$tab);
}

beforeEach(function () {
    $this->seed([RoleSeeder::class, SettingsSeeder::class]);
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie']), fn (User $user) => $user->assignRole(Role::Administrator->value));
    $this->actingAs($this->admin);
});

it('updates the preview and the contrast table when Primary changes, without a request', function () {
    $page = settingsTab('theme')->assertSee('Contrast check');
    $page->script('window.__livewire = []; const f = window.fetch; window.fetch = (...a) => { const u = String(a[0]?.url ?? a[0]); if (u.includes("livewire")) { window.__livewire.push(u) } return f(...a) }');

    $page->type('#c-primary-hex', '#E0D4FF')
        ->assertSeeIn('#contrast', 'Fails')
        ->assertSeeIn('#doc-status', 'Draft · 1 section changed')
        ->assertSeeIn('#pv-chip', 'Showing your draft — not live yet');

    expect($page->script('getComputedStyle(document.getElementById("pv")).getPropertyValue("--pv-primary").trim()'))->toBe('#E0D4FF')
        ->and($page->script('window.__livewire'))->toBe([]);
});

/* The reference lays each size's radio over its label (.seg-opt input{inset:0}), so the tests pick the radio. */
it('sizes the preview at 1280, 768 and 390 px', function () {
    $page = settingsTab('theme')->assertSee('Contrast check');

    expect($page->script('document.getElementById("pv-viewport").style.width'))->toBe('1280px');
    $page->radio('pv-dev', 'tablet');
    expect($page->script('document.getElementById("pv-viewport").style.width'))->toBe('768px');
    $page->radio('pv-dev', 'mobile');
    expect($page->script('document.getElementById("pv-viewport").style.width'))->toBe('390px')
        ->and($page->script('document.getElementById("pv-size").textContent'))->toStartWith('390 px · shown at');
});

it('applies a palette and undoes it', function () {
    $page = settingsTab('theme')->assertSee('High contrast');

    $page->click('High contrast')->assertSee('Palette “High contrast” applied to the draft.')
        ->assertValue('#c-primary-hex', '#7400BD')
        ->click('.toast-undo')
        ->assertValue('#c-primary-hex', '#9601EF')
        ->assertSeeIn('#doc-status', 'Live · v1');
});

it('lays out the info note as an info alert, not as a lead note', function () {
    $page = settingsTab('theme')->assertSee('Need a different colour for one component');

    $note = "getComputedStyle(document.querySelector('#sec-theme .alert.note'))";
    expect($page->script($note.'.flexDirection'))->toBe('row')
        ->and($page->script($note.'.borderTopColor'))->toBe($page->script("getComputedStyle(document.documentElement).getPropertyValue('--color-info-border').trim() && getComputedStyle(Object.assign(document.body.appendChild(document.createElement('i')), {style: 'border:1px solid var(--color-info-border)'})).borderTopColor"));
});

/** The labels the preview header shows, in order. */
function previewMenu(mixed $page): array
{
    return $page->wait(0.3)->script("[...document.querySelectorAll('#pv .pv-nav [data-pvm]')].map(a => a.textContent.trim())");
}

it('reorders the menu by dragging an item, and the preview header follows', function () {
    $page = settingsTab('header')->assertSee('Add menu item');
    expect(previewMenu($page))->toBe(['Services', 'Case Studies', 'Insights', 'About Us', 'Contact Us']);

    // Playwright's dragAndDrop doesn't start a native HTML5 drag on this page (only mousedown reaches it), so the
    // drag is the events a browser sends: press the grip, start, hover the lower half of Services' row, drop.
    $page->script(<<<'JS'
        const builder = document.getElementById('menu-builder');
        const source = builder.querySelector('.mi[data-mid="m5"]');
        source.querySelector('.mi-grip').dispatchEvent(new MouseEvent('mousedown', { bubbles: true }));
        const data = new DataTransfer();
        source.dispatchEvent(new DragEvent('dragstart', { bubbles: true, dataTransfer: data }));
        const row = builder.querySelector('.mi[data-mid="m1"] > .mi-row'), box = row.getBoundingClientRect();
        const at = { bubbles: true, cancelable: true, dataTransfer: data, clientY: box.bottom - 2 };
        row.dispatchEvent(new DragEvent('dragover', at));
        row.dispatchEvent(new DragEvent('drop', at));
        builder.dispatchEvent(new DragEvent('dragend', { bubbles: true }));
        JS);
    $page->assertSee('Menu order updated.');

    expect($page->script("[...document.querySelectorAll('#menu-builder > .mi > .mi-row .mi-title')].map(t => t.textContent.trim())"))
        ->toBe(['Services', 'Contact Us', 'Case Studies', 'Insights', 'About Us'])
        ->and(previewMenu($page))->toBe(['Services', 'Contact Us', 'Case Studies', 'Insights', 'About Us'])
        ->and($page->script("document.querySelectorAll('.mi[data-mid=\"m1\"] .mi-children > .mi').length"))->toBe(5)
        ->and($page->script("document.querySelectorAll('#menu-builder .mi[draggable=\"true\"], #menu-builder .is-dragging, #menu-builder .drop-after').length"))->toBe(0);
});

it('moves a menu item with the arrows and switches it to a mega menu', function () {
    $page = settingsTab('header')->assertSee('Add menu item');

    $page->click('.mi[data-mid="m3"] > .mi-row [data-act="up"]');
    expect(previewMenu($page))->toBe(['Services', 'Insights', 'Case Studies', 'About Us', 'Contact Us']);

    $page->click('.mi[data-mid="m1"] > .mi-row [data-act="edit"]')
        ->select('#mk-d-m1', 'link')
        ->assertDontSee('Mega menu ·')
        ->assertSee('Dropdown · 5')
        ->select('#mk-d-m1', 'mega')
        ->assertSee('Mega menu · 5')
        ->assertVisible('#mk-c-m1');
});

it('stops adding top menu items at 7 and footer columns at 4', function () {
    $page = settingsTab('header')->assertSee('Add menu item');
    $page->click('#menu-add')->click('#menu-add');
    expect($page->script("document.getElementById('menu-add').disabled"))->toBeTrue()
        ->and($page->script("document.querySelectorAll('#menu-builder > .mi').length"))->toBe(7);

    $page->script("location.hash = '#footer'");
    $page->assertVisible('#sec-footer');
    for ($i = 0; $i < 4 && ! $page->script("document.getElementById('col-add').disabled"); $i++) {
        $page->click('#col-add');
    }
    expect($page->script("document.querySelectorAll('#cols-builder > .col-card').length"))->toBe(4);
});

/**
 * Picks a file of $bytes bytes on an upload tile, as the file picker would. The plugin's in-process server
 * doesn't pass uploaded files to Laravel (see tests/Browser/MediaLibraryTest.php), so what reaches the server
 * is covered by tests/Feature/Settings/SettingsUploadsTest.php; this drives what happens in the page.
 */
function pickFile(mixed $page, string $tile, int $bytes, string $type = 'image/png'): void
{
    $page->script(<<<JS
        (() => {
            const files = new DataTransfer();
            files.items.add(new File([new Uint8Array({$bytes})], '{$tile}.bin', { type: '{$type}' }));
            const input = document.querySelector('[data-up-file="{$tile}"]');
            input.files = files.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        })()
        JS);
}

it('refuses a file over the tile’s limit before uploading it, as the reference does', function () {
    $page = settingsTab('brand')->assertSee('Bookmark icon');
    $page->script('window.__livewire = []; const f = window.fetch; window.fetch = (...a) => { const u = String(a[0]?.url ?? a[0]); if (u.includes("livewire")) { window.__livewire.push(u) } return f(...a) }');

    pickFile($page, 'up-touch', 3 * 1024 * 1024);

    $page->assertSeeIn('#up-touch-err', 'That file is 3.0 MB. The limit here is 2 MB.')
        ->assertPresent('#up-touch.is-error');
    expect($page->script('window.__livewire'))->toBe([]);
});

it('removes the hero image from the draft and brings it back with Undo', function () {
    $page = settingsTab('home')->assertSee('Homepage sections');
    $page->script("document.querySelector('input[x-model=\"form.home.heroBg\"][value=\"image\"]').click()");

    $page->assertVisible('#up-hero img')
        ->click('[data-up-remove="up-hero"]')
        ->assertSee('Image removed from the draft.')
        ->assertMissing('#up-hero img')
        ->assertSeeIn('[data-up="up-hero"]', 'Upload')
        ->click('.toast-undo')
        ->assertVisible('#up-hero img')
        ->assertSeeIn('[data-up="up-hero"]', 'Replace')
        ->assertNoJavaScriptErrors();
});

it('shows an upload refusal under the hero and social image tiles too', function (string $tab, string $tile) {
    $page = settingsTab($tab);
    if ($tile === 'up-hero') {
        $page->script("document.querySelector('input[x-model=\"form.home.heroBg\"][value=\"image\"]').click()");
    }

    pickFile($page, $tile, 6 * 1024 * 1024, 'image/jpeg');

    $page->assertVisible('#'.$tile.'-err')
        ->assertSeeIn('#'.$tile.'-err', 'That file is 6.0 MB. The limit here is 5 MB.')
        ->assertPresent('#'.$tile.'.is-error');
})->with([['home', 'up-hero'], ['seo', 'up-og']]);

it('adds, checks and removes redirect rows as the reference does', function () {
    $page = settingsTab('seo')->assertSee('Redirects');
    $rows = fn (): int => $page->script("document.querySelectorAll('#redirects [data-ri]').length");
    $before = $rows();

    $page->click('#redir-add');
    expect($rows())->toBe($before + 1);
    $last = '#redirects [data-ri="'.$before.'"]';

    $page->type($last.' [data-rk="from"]', 'old-page')
        ->assertPresent($last.' .input.is-error')
        ->assertAttribute($last.' [data-rk="from"]', 'title', 'Start the old address with /')
        ->clear($last.' [data-rk="from"]')
        ->type($last.' [data-rk="from"]', '/old-page')
        ->type($last.' [data-rk="to"]', '/services')
        ->assertNotPresent($last.' .input.is-error')
        ->select($last.' [data-rk="type"]', '302');
    expect($page->script("Alpine.\$data(document.querySelector('[x-data]')).form.seo.redirects.at(-1)"))
        ->toBe(['from' => '/old-page', 'to' => '/services', 'type' => '302']);

    $page->click($last.' [data-ract="del"]');
    expect($rows())->toBe($before);
});

it('sets a component override and goes back to the theme default', function () {
    $page = settingsTab('adv')->assertSee('Component overrides');
    $row = '.ov-row:has([data-ov="oHeader"])';

    $page->assertSeeIn($row.' .ov-inherit', 'Theme default')
        ->assertNotPresent($row.'.is-set');
    $page->script("const i = document.querySelector('[data-ov=\"oHeader\"]'); i.value = '#0b1f3a'; i.dispatchEvent(new Event('input', { bubbles: true }))");

    $page->assertSeeIn($row.' .ov-inherit', 'Override #0B1F3A')
        ->assertPresent($row.'.is-set')
        ->click($row.' [data-ov-clear]')
        ->assertSeeIn($row.' .ov-inherit', 'Theme default')
        ->assertNotPresent($row.'.is-set');
});

it('locks scripts, CSS and overrides for an Administrator without manage code', function (string $tab, ThemePreference $theme) {
    Spatie\Permission\Models\Role::findByName(Role::Administrator->value, 'web')->revokePermissionTo(Permission::ManageCode->value);
    $this->admin->forceFill(['theme' => $theme])->save();
    $this->actingAs($this->admin->fresh());

    settingsTab($tab)
        ->assertVisible('#code-locked-'.$tab)
        ->assertSeeIn('#code-locked-'.$tab, 'Custom scripts and CSS need the “manage code” permission. Ask an Administrator.')
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(fullPage: true, filename: 'site-settings-'.$tab.'-locked-'.$theme->value);
})->with(['integr', 'adv'])->with(ThemePreference::cases());

it('publish shows the confirm and then the published state', function () {
    $page = settingsTab('brand')->assertSee('Branding & typography');

    $page->type('#b-name', 'Gigastack Labs')
        ->click('#publish')
        ->assertSeeIn('#dlg', 'Publish site settings?')
        ->assertSeeIn('#dlg-text', 'Changed: Branding & typography')
        ->assertSeeIn('#dlg-ok', 'Publish v2')
        ->assertNoAccessibilityIssues()
        ->click('#dlg-ok')
        ->assertSee('Published v2. The website updates within a minute.')
        ->assertSeeIn('#doc-status', 'Live · v2')
        ->assertSeeIn('#save-text', 'Published')
        ->assertSeeIn('#save-text', 'by Stephanie')
        ->assertNoJavaScriptErrors();

    expect(SiteSettingsVersion::currentPublished()->settings()->brand->name)->toBe('Gigastack Labs');
});

/** No axe check here: the preview shows the failing colours on purpose. */
it('blocks publishing on failing contrast and lists the problem', function (ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();
    $page = settingsTab('theme')->assertSee('Contrast check');

    $page->type('#c-primary-hex', '#E0D4FF')
        ->click('#publish')
        ->assertVisible('#errors')
        ->assertSeeIn('#errors', 'fails contrast')
        ->assertMissing('#dlg:not([hidden])')
        ->assertNoJavaScriptErrors()
        ->screenshot(fullPage: true, filename: 'site-settings-publish-blocked-'.$theme->value);

    expect(SiteSettingsVersion::currentPublished()->version)->toBe(1);
})->with(ThemePreference::cases());

it('saves the draft', function () {
    $page = settingsTab('brand')->assertSee('Branding & typography');

    $page->type('#b-name', 'Gigastack')
        ->click('Save draft')
        ->assertSee('Draft saved. Only CMS users can see it in the preview.')
        ->assertSeeIn('#save-text', 'Draft saved');
});

it('matches the reference tabs', function (string $tab, ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();

    settingsTab($tab)
        ->assertTitle('Site settings · Gigastack Technology CMS')
        ->assertVisible('#sec-'.$tab)
        ->assertNoJavaScriptErrors()
        ->assertNoAccessibilityIssues()
        ->screenshot(fullPage: true, filename: 'site-settings-'.$tab.'-'.$theme->value);
})->with(['theme', 'brand', 'header', 'footer', 'home', 'comp', 'contact', 'seo', 'integr', 'status', 'adv', 'history'])->with(ThemePreference::cases());

it('restores an older version into the draft from History', function () {
    $data = SettingsDefaults::draft()->toArray();
    $data['brand']['name'] = 'Gigastack Old';
    SiteSettingsVersion::factory()->archived()->create(['version' => 0, 'data' => $data, 'published_at' => now()->subWeek()]);

    $page = settingsTab('history')->assertSee('Published versions')->assertSeeIn('#versions', 'Live');

    $page->click('#versions .ver:not(.is-live) button')
        ->assertSeeIn('#dlg', 'Restore v0 into the draft?')
        ->click('#dlg-ok')
        ->assertSee('v0 restored into the draft. Review it, then publish.')
        ->assertSeeIn('#doc-status', 'Draft · 1 section changed')
        ->assertSeeIn('#activity', 'Restored version 0 into the draft by Stephanie')
        ->assertNoJavaScriptErrors();

    expect(SiteSettingsVersion::currentDraft()->settings()->brand->name)->toBe('Gigastack Old');
});

it('shows the preview at each size as the reference does', function (string $size, ThemePreference $theme) {
    $this->admin->forceFill(['theme' => $theme])->save();
    $page = settingsTab('theme')->assertSee('Contrast check');

    $page->radio('pv-dev', $size)
        ->wait(0.4)
        ->assertNoJavaScriptErrors()
        ->screenshot(filename: 'site-settings-preview-'.$size.'-'.$theme->value);
})->with(['desktop', 'tablet', 'mobile'])->with(ThemePreference::cases());
