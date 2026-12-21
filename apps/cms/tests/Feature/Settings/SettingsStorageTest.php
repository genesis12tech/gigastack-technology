<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Settings\Actions\ResetSettingsTab;
use App\Domain\Settings\Actions\SaveSettingsDraft;
use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Enums\SettingsStatus;
use App\Domain\Settings\Exceptions\StaleSettings;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsDefaults;
use App\Domain\Settings\SettingsProblems;
use App\Domain\Settings\SettingsTab;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;
use Spatie\Activitylog\Models\Activity;

/*
| C7 (FR-C15): one draft, one published, the rest archived; the draft is saved whole, logged by
| changed key, and reset one tab at a time.
*/

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie']), fn (User $user) => $user->assignRole(Role::Administrator->value));
    $this->published = SiteSettingsVersion::factory()->published()->create(['version' => 1, 'data' => SettingsDefaults::draft()->toArray()]);
});

function draftWith(callable $change): SiteSettingsData
{
    $data = SiteSettingsVersion::currentDraft()->settings()->toArray();
    $change($data);

    return SiteSettingsData::validateAndCreate($data);
}

it('never creates a second draft', function () {
    $first = SiteSettingsVersion::currentDraft();
    $again = SiteSettingsVersion::currentDraft();

    expect($again->id)->toBe($first->id)
        ->and($first->status)->toBe(SettingsStatus::Draft)
        ->and($first->version)->toBe(2)
        ->and($first->settings()->toArray())->toBe($this->published->settings()->toArray());

    expect(fn () => SiteSettingsVersion::factory()->draft()->create())->toThrow(UniqueConstraintViolationException::class);
});

it('saves the draft, leaves the published version alone and logs the changed keys with code redacted', function () {
    $draft = SiteSettingsVersion::currentDraft();
    $data = draftWith(function (array &$d) {
        $d['theme']['primary'] = '#7400BD';
        $d['brand']['name'] = 'Gigastack';
        $d['integr']['head'] = '<script src="https://example.com/a.js"></script>';
    });

    app(SaveSettingsDraft::class)->handle($data, $this->admin, $draft->revision);

    expect(SiteSettingsVersion::currentDraft()->settings()->theme->primary)->toBe('#7400BD')
        ->and($this->published->fresh()->settings()->theme->primary)->toBe('#9601EF');

    $log = Activity::query()->where('log_name', 'settings')->latest('id')->first();
    expect($log->description)->toBe('Draft saved by Stephanie · 3 changes')
        ->and($log->properties['changes'])->toEqual([
            'brand.name' => ['old' => 'Gigastack Technology', 'new' => 'Gigastack'],
            'integr.head' => ['old' => null, 'new' => null, 'redacted' => true],
            'theme.primary' => ['old' => '#9601EF', 'new' => '#7400BD'],
        ]);
});

it('refuses a stale save and writes nothing', function () {
    $draft = SiteSettingsVersion::currentDraft();
    $seen = $draft->revision;
    app(SaveSettingsDraft::class)->handle(draftWith(fn (array &$d) => $d['brand']['name'] = 'First'), $this->admin, $seen);

    expect(fn () => app(SaveSettingsDraft::class)->handle(draftWith(fn (array &$d) => $d['brand']['name'] = 'Second'), $this->admin, $seen))
        ->toThrow(StaleSettings::class, 'Someone else changed these settings. Reload to see their changes.');

    expect(SiteSettingsVersion::currentDraft()->settings()->brand->name)->toBe('First');
});

it('resets one tab to its defaults and leaves the others', function () {
    $draft = SiteSettingsVersion::currentDraft();
    app(SaveSettingsDraft::class)->handle(draftWith(function (array &$d) {
        $d['brand']['name'] = 'Changed';
        $d['brand']['h1d'] = 60;
        $d['contact']['email'] = 'hi@example.com';
    }), $this->admin, $draft->revision);

    app(ResetSettingsTab::class)->handle(SettingsTab::Brand, $this->admin);

    $after = SiteSettingsVersion::currentDraft()->settings();
    expect($after->brand->name)->toBe('Gigastack Technology')
        ->and($after->brand->h1d)->toBe(56)
        ->and($after->contact->email)->toBe('hi@example.com')
        ->and(Activity::query()->where('log_name', 'settings')->latest('id')->value('description'))->toBe('Tab “Branding & type” reset to defaults by Stephanie');
});

it('refuses a draft that breaks the shape: 8 top menu items, 13 dropdown links, 5 footer columns, an unknown option', function (callable $change) {
    expect(fn () => draftWith($change))->toThrow(ValidationException::class);
})->with([
    '8 top items' => [fn (array &$d) => $d['menu'] = array_fill(0, 8, $d['menu'][1])],
    '13 dropdown links' => [fn (array &$d) => $d['menu'][0]['children'] = array_fill(0, 13, $d['menu'][0]['children'][0])],
    '5 footer columns' => [fn (array &$d) => $d['footer']['cols'] = array_fill(0, 5, $d['footer']['cols'][0])],
    'unknown header layout' => [fn (array &$d) => $d['header']['layout'] = 'sideways'],
]);

it('lists the reference problems that block publishing, with the reference messages', function (callable $change, string $tab, string $message) {
    $problems = SettingsProblems::find(draftWith($change));

    expect(collect($problems)->where('tab', $tab)->pluck('message')->all())->toContain($message);
})->with([
    'H1 desktop 100' => [fn (array &$d) => $d['brand']['h1d'] = 100, 'brand', 'Use 24–96 px'],
    'mobile body 14' => [fn (array &$d) => $d['brand']['bodym'] = 14, 'brand', 'Mobile body text must be at least 15 px'],
    'long header button' => [fn (array &$d) => $d['header']['ctaLabel'] = str_repeat('a', 25), 'header', 'Keep it to 24 characters (25 now)'],
    'blank company' => [fn (array &$d) => $d['contact']['company'] = '', 'contact', 'Registered company name is required'],
    'bad email' => [fn (array &$d) => $d['contact']['email'] = 'nope', 'contact', 'Use a valid email, e.g. hello@company.com'],
    'bad hex' => [fn (array &$d) => $d['theme']['primary'] = '#12', 'theme', 'Use a hex colour like #9601EF'],
    'title without {page}' => [fn (array &$d) => $d['seo']['pattern'] = 'Gigastack', 'seo', 'Include {page} so every page gets its own title'],
    'bad GA4 id' => [fn (array &$d) => $d['integr']['ga'] = 'UA-1', 'integr', 'A GA4 ID looks like G-7QX2LM4K9P'],
    'menu item without a link' => [fn (array &$d) => $d['menu'][1]['url'] = 'case-studies', 'header', '“Case Studies” needs a link starting with / or https://'],
    'redirect to itself' => [fn (array &$d) => $d['seo']['redirects'][0]['to'] = $d['seo']['redirects'][0]['from'], 'seo', 'Redirect 1: Can’t redirect a page to itself'],
    'announcement ends first' => [function (array &$d) {
        $d['header']['announce'] = true;
        $d['header']['announceStart'] = '2027-01-10';
        $d['header']['announceEnd'] = '2027-01-01';
    }, 'header', 'Must be after the start date'],
]);

it('has no problems with the defaults', function () {
    expect(SettingsProblems::find(SettingsDefaults::draft()))->toBe([]);
});
