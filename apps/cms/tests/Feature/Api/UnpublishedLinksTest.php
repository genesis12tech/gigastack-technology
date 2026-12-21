<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\UnpublishContent;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * A link to a page the API would answer 404 for is left out where it is served (FR-A01): unpublishing
 * a page must not leave its parent, its siblings or the menu pointing at it until they are republished.
 */
function setSubServiceStatus(string $slug, ContentStatus $status): void
{
    SubService::query()->where('slug', $slug)->firstOrFail()->forceFill(['status' => $status])->save();
}

/**
 * @param  array<string, mixed>|list<mixed>  $payload
 * @return list<string>
 */
function servedHrefs(array $payload): array
{
    $hrefs = [];
    array_walk_recursive($payload, function (mixed $value, string|int $key) use (&$hrefs): void {
        if ($key === 'href' && is_string($value)) {
            $hrefs[] = $value;
        }
    });

    return $hrefs;
}

const KOTLIN = '/services/mobile-app-development/kotlin-app-development';

it('leaves an unpublished sub-service out of its service page lists', function () {
    seedLiveSite();
    setSubServiceStatus('kotlin-app-development', ContentStatus::Draft);

    $service = apiGet('services/mobile-app-development')->assertOk()->json();

    expect(array_column($service['subServices'], 'href'))->not->toContain(KOTLIN)
        ->and(array_column($service['subServiceCards'], 'href'))->not->toContain(KOTLIN)
        ->and(array_column($service['subServices'], 'slug'))->not->toContain('kotlin-app-development')
        ->and(count($service['subServices']))->toBe(count(contractFixture('getService/mobile-app-development.json')['subServices']) - 1);
});

it('leaves an unpublished sub-service out of the mega menu', function () {
    seedLiveSite();
    setSubServiceStatus('kotlin-app-development', ContentStatus::Draft);

    expect(servedHrefs(apiGet('navigation')->assertOk()->json()))->not->toContain(KOTLIN)
        ->and(servedHrefs(apiGet('settings')->assertOk()->json()))->not->toContain(KOTLIN);
});

it('leaves an unpublished sub-service out of a sibling page', function () {
    seedLiveSite();
    setSubServiceStatus('php-framework', ContentStatus::Draft);

    $cms = apiGet('services/web-development/cms')->assertOk()->json();

    expect(servedHrefs($cms))->not->toContain('/services/web-development/php-framework')
        ->and(servedHrefs($cms))->toContain('/services/web-development/mean-stack')
        // The payload's own address is not a list entry and stays.
        ->and($cms['href'])->toBe('/services/web-development/cms');
});

it('drops a whole mega menu column when its service is unpublished', function () {
    seedLiveSite();
    Service::query()->where('slug', 'branding')->firstOrFail()->forceFill(['status' => ContentStatus::Draft])->save();

    $hrefs = servedHrefs(apiGet('navigation')->assertOk()->json());

    expect($hrefs)->not->toContain('/services/branding')
        ->and(array_filter($hrefs, fn (string $href): bool => str_starts_with($href, '/services/branding/')))->toBe([]);
});

it('serves every link again once the page is republished', function () {
    seedLiveSite();
    setSubServiceStatus('kotlin-app-development', ContentStatus::Draft);
    setSubServiceStatus('kotlin-app-development', ContentStatus::Published);

    apiGet('services/mobile-app-development')->assertOk()->assertExactJson(contractFixture('getService/mobile-app-development.json'));
    expect(servedHrefs(apiGet('navigation')->assertOk()->json()))->toContain(KOTLIN);
});

/**
 * Pages that link to an address are refreshed on the website when it goes off or comes back, so their
 * cached copies drop or regain the link without being republished.
 *
 * @return list<list<string>>
 */
function revalidatedTagsAfter(Closure $change): array
{
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);

    $change(User::factory()->create());
    app()->terminate();

    return Http::recorded()->map(fn (array $pair): array => $pair[0]['tags'])->values()->all();
}

it('refreshes the pages that link to a sub-service when it is unpublished', function () {
    seedLiveSite();
    $phpFramework = SubService::query()->where('slug', 'php-framework')->firstOrFail();

    $tags = revalidatedTagsAfter(fn (User $user) => app(UnpublishContent::class)->handle($phpFramework, $user));

    expect($tags)->toHaveCount(1)
        ->and($tags[0])->toContain('sub-service:php-framework', 'sub-service:cms', 'service:web-development', 'navigation');
});

it('refreshes the pages that link to a sub-service when it is published again', function () {
    seedLiveSite();
    $phpFramework = SubService::query()->where('slug', 'php-framework')->firstOrFail();
    $phpFramework->forceFill(['status' => ContentStatus::Draft, 'published' => null])->save();

    $tags = revalidatedTagsAfter(fn (User $user) => app(PublishContent::class)->handle($phpFramework, $user));

    expect($tags)->toHaveCount(1)
        ->and($tags[0])->toContain('sub-service:php-framework', 'sub-service:cms');
});
