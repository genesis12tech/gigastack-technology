<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Settings\Actions\PublishSettings;
use App\Domain\Settings\Enums\SettingsStatus;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Models\User;
use Database\Seeders\RedirectSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Support\Facades\Http;

/** Legal pages seed as Draft; the fixtures show them live, so publish them as a test state (D12). */
function publishSeededLegalPages(): void
{
    LegalPage::query()->get()->each(fn (LegalPage $page) => $page->forceFill([
        'status' => ContentStatus::Published,
        'published' => $page->draft,
        'published_at' => now(),
    ])->save());
}

/**
 * @param  list<array{path: string, lastModified: string, indexable: bool}>  $entries
 * @return list<array{path: string, lastModified: string, indexable: bool}>
 */
function normaliseSitemapDates(array $entries, string $to): array
{
    return array_map(fn (array $entry) => ['path' => $entry['path'], 'lastModified' => $to, 'indexable' => $entry['indexable']], $entries);
}

it('serves the published settings', function () {
    seedLiveSite();

    apiGet('settings')->assertOk()->assertExactJson(contractFixture('getSettings/default.json'));
});

it('serves the navigation without links to unpublished legal pages', function () {
    seedLiveSite();

    $fixture = contractFixture('getNavigation/default.json');
    $expected = $fixture;
    $expected['legal'] = [];

    apiGet('navigation')->assertOk()->assertExactJson($expected);

    publishSeededLegalPages();

    apiGet('navigation')->assertOk()->assertExactJson($fixture);
});

it('lists the redirects in creation order without the source', function () {
    seedLiveSite();
    app(RedirectSeeder::class)->run();

    $response = apiGet('redirects')->assertOk();

    expect($response->json())->toBe(contractFixture('listRedirects/default.json'));
});

it('lists the sitemap, skipping unpublished legal pages', function () {
    seedLiveSite();

    $draft = apiGet('sitemap')->assertOk()->json();
    expect($draft)->toHaveCount(45)
        ->and(array_column($draft, 'path'))->not->toContain('/privacy-policy', '/terms');

    publishSeededLegalPages();

    $live = apiGet('sitemap')->assertOk()->json();
    $fixture = contractFixture('getSitemap/default.json');
    expect($live)->toHaveCount(47)
        ->and(normaliseSitemapDates($live, $fixture[0]['lastModified']))->toBe($fixture);
});

it('drops a sub-service and its address once the parent service is unpublished', function () {
    seedLiveSite();

    $service = Service::query()->where('slug', 'branding')->firstOrFail();
    $service->forceFill(['status' => ContentStatus::Draft])->save();

    $paths = array_column(apiGet('sitemap')->assertOk()->json(), 'path');
    expect($paths)->not->toContain('/services/branding', '/services/branding/brand-identity');
    expect(SubService::query()->where('service_id', $service->id)->publishedOnly()->exists())->toBeTrue();
});

it('answers 404 on all four site endpoints until the settings are published', function (string $path) {
    seedLiveSite();
    SiteSettingsVersion::query()->delete();

    $response = apiGet($path)->assertNotFound()->assertHeader('content-type', 'application/problem+json');

    expect($response->json())->toBe([
        'type' => 'https://gigastacktechnology.in/problems/not-found',
        'title' => 'Not found',
        'status' => 404,
        'detail' => 'Site settings are not published yet.',
        'errors' => [],
    ]);
    expect($response->getContent())->toContain('"errors":{}');
})->with(['settings', 'navigation', 'redirects', 'sitemap']);

it('shows a legal page published after the settings were published, without publishing them again', function () {
    seedLiveSite();
    Http::fake();
    $admin = User::query()->where('email', UserSeeder::ADMINISTRATOR)->firstOrFail();

    // A real publish while both legal pages are still Draft.
    SiteSettingsVersion::currentDraft();
    $published = app(PublishSettings::class)->handle($admin);
    expect($published->public['navigation']['legal'])->toHaveCount(2);
    expect(apiGet('navigation')->assertOk()->json('legal'))->toBe([]);

    $terms = LegalPage::query()->where('slug', 'terms')->firstOrFail();
    $terms->forceFill(['status' => ContentStatus::Published, 'published' => $terms->draft, 'published_at' => now()])->save();

    expect(apiGet('navigation')->assertOk()->json('legal'))->toEqual([['label' => 'Terms & Conditions', 'href' => '/terms']]);
});

it('builds settings and navigation from the stored settings when the version has no public payload', function () {
    seedLiveSite();
    publishSeededLegalPages();
    $version = SiteSettingsVersion::query()->where('status', SettingsStatus::Published)->firstOrFail();
    $version->forceFill(['public' => null])->save();

    apiGet('settings')->assertOk()->assertExactJson(contractFixture('getSettings/default.json'));
    apiGet('navigation')->assertOk()->assertExactJson(contractFixture('getNavigation/default.json'));
});
