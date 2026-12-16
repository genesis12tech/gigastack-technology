<?php

use App\Domain\Identity\Enums\Permission;
use App\Domain\Identity\Enums\Role;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsDefaults;
use App\Domain\Settings\SettingsProblems;
use App\Livewire\Settings\SiteSettingsEditor;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role as RoleModel;

/*
| Site Settings › SEO, Integrations and Advanced (reference/cms site-settings, FR-C15). Custom scripts, custom
| CSS and the component overrides need `manage code` on the server, whatever the browser sends; every change
| is logged, scripts and CSS without their content.
*/

beforeEach(function () {
    $this->seed([RoleSeeder::class, SettingsSeeder::class]);
});

function settingsAdmin(bool $canCode = true): User
{
    if (! $canCode) {
        RoleModel::findByName(Role::Administrator->value, 'web')->revokePermissionTo(Permission::ManageCode->value);
    }

    return tap(User::factory()->create(), fn (User $user) => $user->assignRole(Role::Administrator->value))->fresh();
}

/** Stores $changes (dot keys) straight into the draft, as someone with manage code would have. */
function draftHolds(array $changes): void
{
    $draft = SiteSettingsVersion::currentDraft();
    $draft->update(['data' => settingsForm($changes)]);
}

function codeSave(array $changes): Testable
{
    return Livewire::test(SiteSettingsEditor::class)->call('save', settingsForm($changes), SiteSettingsVersion::currentDraft()->revision);
}

it('a code Administrator can change scripts and CSS and each change is logged without its content', function () {
    $this->actingAs(settingsAdmin());

    codeSave([
        'integr.head' => '<script src="https://chat.example.com/w.js"></script>',
        'integr.body' => '<noscript>secret-body</noscript>',
        'adv.css' => '.hero { letter-spacing: -.01em; }',
        'adv.oHeader' => '#0B1F3A',
    ])->assertReturned(fn (array $r): bool => $r['ok'] === true);

    $settings = SiteSettingsVersion::currentDraft()->settings();
    expect($settings->integr->head)->toBe('<script src="https://chat.example.com/w.js"></script>')
        ->and($settings->adv->css)->toBe('.hero { letter-spacing: -.01em; }')
        ->and($settings->adv->oHeader)->toBe('#0B1F3A');

    $entry = Activity::query()->where('log_name', 'settings')->latest('id')->firstOrFail();
    $changes = $entry->properties['changes'];
    expect($changes['integr.head'])->toEqual(['old' => null, 'new' => null, 'redacted' => true])
        ->and($changes['integr.body'])->toEqual(['old' => null, 'new' => null, 'redacted' => true])
        ->and($changes['adv.css'])->toEqual(['old' => null, 'new' => null, 'redacted' => true])
        ->and($changes['adv.oHeader'])->toEqual(['old' => '', 'new' => '#0B1F3A'])
        ->and(json_encode($entry->properties))->not->toContain('chat.example.com')->not->toContain('secret-body')->not->toContain('letter-spacing');
});

it('a non-code Administrator sees the locked state', function () {
    $this->actingAs(settingsAdmin(canCode: false));

    Livewire::test(SiteSettingsEditor::class)
        ->assertSeeHtml('id="in-head" rows="4" disabled')
        ->assertSeeHtml('id="in-body" rows="4" disabled')
        ->assertSeeHtml('id="adv-css" rows="8" disabled')
        ->assertSeeHtml('data-ov="oHeader" aria-label="Header background override" disabled')
        ->assertSeeHtml('data-ov-clear="oHeader" disabled')
        ->assertSee('Custom scripts and CSS need the “manage code” permission. Ask an Administrator.')
        ->assertDontSeeHtml('id="in-ga" type="text" x-model="form.integr.ga" data-key="integr.ga" placeholder="G-XXXXXXXXXX" autocomplete="off" disabled');

    RoleModel::findByName(Role::Administrator->value, 'web')->givePermissionTo(Permission::ManageCode->value);
    $this->actingAs(settingsAdmin());
    Livewire::test(SiteSettingsEditor::class)
        ->assertDontSeeHtml('id="in-head" rows="4" disabled')
        ->assertDontSee('Custom scripts and CSS need the “manage code” permission. Ask an Administrator.');
});

it('a non-code Administrator can’t change scripts or CSS through any action', function () {
    draftHolds(['integr.head' => '<!-- chat -->', 'adv.css' => '.a { color: red; }']);
    $this->actingAs(settingsAdmin(canCode: false));
    $before = SiteSettingsVersion::currentDraft()->fresh();

    foreach ([
        ['integr.head' => '<script src="https://evil.example/x.js"></script>'],
        ['integr.body' => '<script>alert(1)</script>'],
        ['adv.css' => 'body { display: none; }'],
        ['adv.oLink' => '#FF0000'],
    ] as $change) {
        codeSave($change)->assertForbidden();
    }
    Livewire::test(SiteSettingsEditor::class)->call('resetTab', 'integr')->assertForbidden();
    Livewire::test(SiteSettingsEditor::class)->call('resetTab', 'adv')->assertForbidden();
    Livewire::test(SiteSettingsEditor::class)
        ->call('save', settingsForm(['integr.head' => '<script>x</script>', 'brand.name' => 'Other']), $before->revision)
        ->assertForbidden();

    $after = SiteSettingsVersion::currentDraft()->fresh();
    expect($after->data)->toBe($before->data)
        ->and($after->revision)->toBe($before->revision);
});

it('lets a non-code Administrator save other fields and reset Integrations while the scripts stay the same', function () {
    $this->actingAs(settingsAdmin(canCode: false));

    codeSave(['integr.ga' => 'G-7QX2LM4K9P', 'brand.name' => 'Gigastack'])->assertReturned(fn (array $r): bool => $r['ok'] === true);
    expect(SiteSettingsVersion::currentDraft()->settings()->integr->ga)->toBe('G-7QX2LM4K9P');

    Livewire::test(SiteSettingsEditor::class)->call('resetTab', 'integr')->assertOk();
    expect(SiteSettingsVersion::currentDraft()->settings()->integr->ga)->toBe(SettingsDefaults::draft()->integr->ga);
});

it('redirect rows validate paths and duplicates', function () {
    $this->actingAs(settingsAdmin());
    $rows = [
        ['from' => '/old', 'to' => '/new', 'type' => '301'],
        ['from' => 'old-2', 'to' => '/new', 'type' => '301'],
        ['from' => '/old', 'to' => '/other', 'type' => '302'],
        ['from' => '/same', 'to' => '/same', 'type' => '301'],
        ['from' => '/away', 'to' => 'example.com', 'type' => '301'],
        ['from' => '/fine', 'to' => 'https://example.com/x', 'type' => '302'],
    ];
    codeSave(['seo.redirects' => $rows])->assertReturned(fn (array $r): bool => $r['ok'] === true);

    $messages = collect(SettingsProblems::find(SiteSettingsVersion::currentDraft()->settings()))->where('tab', 'seo')->pluck('message')->all();
    expect($messages)->toBe([
        'Redirect 2: Start the old address with /',
        'Redirect 3: This address already has a redirect',
        'Redirect 4: Can’t redirect a page to itself',
        'Redirect 5: Start with / or https://',
    ]);

    codeSave(['seo.redirects' => [['from' => '/a', 'to' => '/b', 'type' => '308']]])->assertReturned(fn (array $r): bool => $r['ok'] === false);
});

it('the 404 card saves heading and text and keeps the buttons the website uses', function () {
    $this->actingAs(settingsAdmin());
    $buttons = SiteSettingsVersion::currentDraft()->settings()->seo->notFoundButtons;

    codeSave(['seo.h404' => 'Nothing here', 'seo.t404' => 'Try the menu.'])->assertReturned(fn (array $r): bool => $r['ok'] === true);

    $seo = SiteSettingsVersion::currentDraft()->settings()->seo;
    expect($seo->h404)->toBe('Nothing here')
        ->and($seo->t404)->toBe('Try the menu.')
        ->and($seo->notFoundButtons)->toEqual($buttons)->not->toBe([]);
});

it('blocks publishing while the custom CSS has a syntax problem', function () {
    $this->actingAs(settingsAdmin());
    codeSave(['adv.css' => ".a { color: red; }\n.b {"])->assertReturned(fn (array $r): bool => $r['ok'] === true);

    expect(SettingsProblems::find(SiteSettingsVersion::currentDraft()->settings()))
        ->toContain(['tab' => 'adv', 'field' => 'adv.css', 'message' => 'Custom CSS: unclosed { on line 2.']);
});
