<?php

use App\Domain\Identity\Enums\Role;
use App\Domain\Publishing\Models\Redirect;
use App\Domain\Settings\Actions\ClearSiteCache;
use App\Domain\Settings\Actions\PublishSettings;
use App\Domain\Settings\Actions\SaveSettingsDraft;
use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Enums\SettingsStatus;
use App\Domain\Settings\Exceptions\SettingsPublishBlocked;
use App\Domain\Settings\Exceptions\StaleSettings;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Livewire\Settings\SiteSettingsEditor;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;

/*
| Site Settings › Publish and Clear cache (reference/cms site-settings, FR-C15, FR-C16, FR-A05). Publishing turns
| the one draft into the next live version in one transaction: contrast fails, CSS problems and field problems
| block it, the settings redirects are replaced, and the website is told to refresh afterwards.
*/

beforeEach(function () {
    $this->seed([RoleSeeder::class, SettingsSeeder::class]);
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
    $this->admin = tap(User::factory()->create(['name' => 'Stephanie']), fn (User $u) => $u->assignRole(Role::Administrator->value))->fresh();
});

/** Stores $changes (dot keys) into the draft. */
function publishDraftWith(array $changes): SiteSettingsVersion
{
    $draft = SiteSettingsVersion::currentDraft();
    $draft->update(['data' => settingsForm($changes)]);

    return $draft->fresh();
}

function blockedProblems(callable $publish): array
{
    try {
        $publish();
    } catch (SettingsPublishBlocked $e) {
        return $e->problems;
    }

    throw new RuntimeException('Publish was not blocked.');
}

it('publish blocks on a failing contrast row and names it', function () {
    publishDraftWith(['theme.muted' => '#9A9CA5']);

    $problems = blockedProblems(fn () => app(PublishSettings::class)->handle($this->admin));

    expect($problems)->toContain(['tab' => 'theme', 'field' => null, 'message' => 'Secondary text on cards fails contrast (2.7 : 1, needs 4.5)'])
        ->and(SiteSettingsVersion::currentPublished()->version)->toBe(1)
        ->and(SiteSettingsVersion::query()->where('draft_key', SiteSettingsVersion::DRAFT_KEY)->exists())->toBeTrue();
});

it('publish blocks on a CSS problem', function () {
    publishDraftWith(['adv.css' => ".a {\n  color: red;\n"]);

    $problems = blockedProblems(fn () => app(PublishSettings::class)->handle($this->admin));

    expect($problems)->toBe([['tab' => 'adv', 'field' => 'adv.css', 'message' => 'Custom CSS: unclosed { on line 1.']]);
});

it('publish blocks on a field problem', function () {
    publishDraftWith(['contact.email' => 'not-an-email']);

    $problems = blockedProblems(fn () => app(PublishSettings::class)->handle($this->admin));

    expect($problems)->toBe([['tab' => 'contact', 'field' => 'contact.email', 'message' => 'Use a valid email, e.g. hello@company.com']]);
});

it('publish turns the draft into the next published version and archives the old one', function () {
    $old = SiteSettingsVersion::currentPublished();
    $draft = publishDraftWith(['brand.name' => 'Gigastack Labs']);

    $published = app(PublishSettings::class)->handle($this->admin);

    expect($published->id)->toBe($draft->id)
        ->and($published->status)->toBe(SettingsStatus::Published)
        ->and($published->version)->toBe(2)
        ->and($published->draft_key)->toBeNull()
        ->and($published->published_at)->not->toBeNull()
        ->and($published->created_by)->toBe($this->admin->id)
        ->and(array_keys($published->public))->toBe(['settings', 'navigation'])
        ->and($old->fresh()->status)->toBe(SettingsStatus::Archived)
        ->and(SiteSettingsVersion::query()->where('status', SettingsStatus::Published)->count())->toBe(1)
        ->and(SiteSettingsVersion::query()->whereNotNull('draft_key')->exists())->toBeFalse();

    $activity = Activity::query()->where('log_name', 'settings')->latest('id')->firstOrFail();
    expect($activity->description)->toBe('Published version 2 by Stephanie')
        ->and($activity->event)->toBe('published');

    expect(SiteSettingsVersion::currentDraft()->settings()->brand->name)->toBe('Gigastack Labs')
        ->and(SiteSettingsVersion::currentDraft()->version)->toBe(3);
});

it('publish replaces settings redirects and leaves content redirects alone', function () {
    Redirect::query()->delete();
    Redirect::factory()->create(['from_path' => '/services/old-slug', 'to_path' => '/services/new-slug']);
    Redirect::factory()->create(['from_path' => '/gone', 'to_path' => '/', 'source' => 'settings']);
    publishDraftWith(['seo.redirects' => [
        ['from' => '/old-about', 'to' => '/about', 'type' => '301'],
        ['from' => '/promo', 'to' => 'https://example.com/offer', 'type' => '302'],
    ]]);

    app(PublishSettings::class)->handle($this->admin);

    expect(Redirect::query()->orderBy('from_path')->get(['from_path', 'to_path', 'type', 'source'])->toArray())->toBe([
        ['from_path' => '/old-about', 'to_path' => '/about', 'type' => 301, 'source' => 'settings'],
        ['from_path' => '/promo', 'to_path' => 'https://example.com/offer', 'type' => 302, 'source' => 'settings'],
        ['from_path' => '/services/old-slug', 'to_path' => '/services/new-slug', 'type' => 301, 'source' => 'content'],
    ]);
});

it('publish revalidates settings, navigation and all', function () {
    app(PublishSettings::class)->handle($this->admin);
    app()->terminate();

    Http::assertSent(fn ($request) => $request->url() === 'https://web.test/api/revalidate'
        && $request['tags'] === ['settings', 'navigation', 'all']);
});

it('publish is all-or-nothing', function () {
    Redirect::query()->delete();
    Redirect::factory()->create(['from_path' => '/gone', 'to_path' => '/', 'source' => 'settings']);
    $old = SiteSettingsVersion::currentPublished();
    $draft = publishDraftWith(['brand.name' => 'Gigastack Labs', 'seo.redirects' => [['from' => '/old-about', 'to' => '/about', 'type' => '301']]]);
    SiteSettingsVersion::updating(function (SiteSettingsVersion $version): void {
        if ($version->status === SettingsStatus::Published && $version->isDirty('status')) {
            throw new RuntimeException('The database went away.');
        }
    });

    expect(fn () => app(PublishSettings::class)->handle($this->admin))->toThrow(RuntimeException::class, 'The database went away.');
    app()->terminate();

    expect($old->fresh()->status)->toBe(SettingsStatus::Published)
        ->and($draft->fresh()->status)->toBe(SettingsStatus::Draft)
        ->and($draft->fresh()->draft_key)->toBe(SiteSettingsVersion::DRAFT_KEY)
        ->and(Redirect::query()->pluck('from_path')->all())->toBe(['/gone'])
        ->and(Activity::query()->where('event', 'published')->exists())->toBeFalse();
    Http::assertNothingSent();
});

it('clear cache revalidates all and is logged', function () {
    app(ClearSiteCache::class)->handle($this->admin);
    app()->terminate();

    Http::assertSent(fn ($request) => $request['tags'] === ['all']);
    expect(Activity::query()->where('log_name', 'settings')->latest('id')->value('description'))->toBe('Cache cleared by Stephanie');
});

it('the screen publishes the browser draft and returns the new live version', function () {
    $this->actingAs($this->admin);

    Livewire::test(SiteSettingsEditor::class)
        ->call('publish', settingsForm(['brand.name' => 'Gigastack Labs']), SiteSettingsVersion::currentDraft()->revision)
        ->assertReturned(fn (array $r): bool => $r['ok'] === true && $r['version'] === 2 && $r['who'] === 'Stephanie' && $r['revision'] === SiteSettingsVersion::currentDraft()->revision);

    expect(SiteSettingsVersion::currentPublished()->settings()->brand->name)->toBe('Gigastack Labs');
});

it('the screen returns the blocking problems and keeps the draft saved', function () {
    $this->actingAs($this->admin);

    Livewire::test(SiteSettingsEditor::class)
        ->call('publish', settingsForm(['theme.muted' => '#9A9CA5']), SiteSettingsVersion::currentDraft()->revision)
        ->assertReturned(fn (array $r): bool => $r['ok'] === false
            && $r['problems'] === [['tab' => 'theme', 'field' => null, 'message' => 'Secondary text on cards fails contrast (2.7 : 1, needs 4.5)']]);

    expect(SiteSettingsVersion::currentPublished()->version)->toBe(1)
        ->and(SiteSettingsVersion::currentDraft()->settings()->theme->muted)->toBe('#9A9CA5');
});

it('the screen clears the cache', function () {
    $this->actingAs($this->admin);

    Livewire::test(SiteSettingsEditor::class)->call('clearCache')
        ->assertReturned(fn (array $r): bool => $r['message'] === 'Cache cleared. Visitors now get the latest published settings.');
});

it('only Administrators can publish or clear the cache', function (Role $role) {
    $this->actingAs(tap(User::factory()->create(), fn (User $u) => $u->assignRole($role->value)));

    expect(fn () => app(PublishSettings::class)->handle(auth()->user()))->toThrow(AuthorizationException::class)
        ->and(fn () => app(ClearSiteCache::class)->handle(auth()->user()))->toThrow(AuthorizationException::class);
    expect(SiteSettingsVersion::currentPublished()->version)->toBe(1);
})->with([Role::ContentEditor, Role::LeadManager]);

/* Final review fixes. */

it('refuses a save made from the draft someone else has since published', function () {
    $seen = SiteSettingsVersion::currentDraft()->revision;
    app(SaveSettingsDraft::class)->handle(SiteSettingsData::from(settingsForm(['brand.name' => 'Published by A'])), $this->admin, $seen);
    app(PublishSettings::class)->handle($this->admin);

    expect(fn () => app(SaveSettingsDraft::class)->handle(SiteSettingsData::from(settingsForm(['footer.desc' => 'B’s stale edit'])), $this->admin, $seen))
        ->toThrow(StaleSettings::class);
    expect(SiteSettingsVersion::currentDraft()->settings()->brand->name)->toBe('Published by A');
});

it('publish blocks a mega menu link that isn’t a service page', function () {
    $menu = settingsForm()['menu'];
    $mega = collect($menu)->search(fn (array $item): bool => $item['display'] === 'mega');
    $menu[$mega]['children'][0]['url'] = '/';
    $label = $menu[$mega]['children'][0]['label'];
    publishDraftWith(['menu' => $menu]);

    $problems = blockedProblems(fn () => app(PublishSettings::class)->handle($this->admin));

    expect($problems)->toBe([['tab' => 'header', 'field' => 'menu.'.$menu[$mega]['children'][0]['id'], 'message' => '“'.$label.'” needs a link to a service page, like /services/web-design']]);
});

it('publish blocks an override colour that isn’t a hex colour', function () {
    publishDraftWith(['adv.oLink' => 'red']);

    $problems = blockedProblems(fn () => app(PublishSettings::class)->handle($this->admin));

    expect($problems)->toBe([['tab' => 'adv', 'field' => 'adv.oLink', 'message' => 'Use a hex colour like #9601EF']]);
});
