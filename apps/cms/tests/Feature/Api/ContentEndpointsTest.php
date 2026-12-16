<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\ApiAbility;

/**
 * Every published detail fixture as [path under /api/v1, fixture file].
 *
 * @return array<string, array{string, string}>
 */
function detailCases(): array
{
    $cases = [];
    foreach (['home', 'about', 'contact'] as $key) {
        $cases["page {$key}"] = ["pages/{$key}", "getPage/{$key}.json"];
    }
    foreach (['branding', 'digital-marketing', 'mobile-app-development', 'web-design', 'web-development'] as $slug) {
        $cases["service {$slug}"] = ["services/{$slug}", "getService/{$slug}.json"];
    }
    foreach (glob(fixturesPath('getSubService/*.json')) ?: [] as $file) {
        $name = basename($file);
        if ($name === '404.json') {
            continue;
        }
        $fixture = contractFixture("getSubService/{$name}");
        $cases["sub-service {$name}"] = ["services/{$fixture['pillar']}/{$fixture['slug']}", "getSubService/{$name}"];
    }
    foreach (['accounting-firm', 'd2c-skincare', 'logistics-saas'] as $slug) {
        $cases["case study {$slug}"] = ["case-studies/{$slug}", "getCaseStudy/{$slug}.json"];
    }
    foreach (['enquiry-form-fixes', 'mobile-performance', 'service-pages'] as $slug) {
        $cases["insight {$slug}"] = ["insights/{$slug}", "getInsight/{$slug}.json"];
    }

    return $cases;
}

it('serves each published item as its fixture with an ETag', function (string $path, string $fixture) {
    seedLiveSite();

    $response = apiGet($path)->assertOk()->assertExactJson(contractFixture($fixture));

    expect($response->headers->get('ETag'))->not->toBeNull();
})->with(detailCases());

it('serves a legal page only once it is published', function () {
    seedLiveSite();

    apiGet('legal/privacy-policy')->assertNotFound()->assertExactJson(contractFixture('getLegalPage/404.json'));

    publishSeededLegalPages();

    foreach (['privacy-policy', 'terms'] as $slug) {
        apiGet("legal/{$slug}")->assertOk()->assertExactJson(contractFixture("getLegalPage/{$slug}.json"));
    }
});

it('answers 404 for an unknown slug', function (string $path, string $fixture) {
    seedLiveSite();

    $response = apiGet($path)->assertNotFound()->assertExactJson(contractFixture($fixture));

    expect($response->headers->get('ETag'))->toBeNull();
})->with([
    'legal' => ['legal/nope', 'getLegalPage/404.json'],
    'service' => ['services/nope', 'getService/404.json'],
    'sub-service' => ['services/web-development/nope', 'getSubService/404.json'],
    'case study' => ['case-studies/nope', 'getCaseStudy/404.json'],
    'insight' => ['insights/nope', 'getInsight/404.json'],
]);

it('answers 404 for an item set back to draft that still holds a published payload', function (string $path, string $fixture, string $model, string $column, string $value) {
    seedLiveSite();
    $model::query()->where($column, $value)->firstOrFail()->forceFill(['status' => ContentStatus::Draft])->save();

    apiGet($path)->assertNotFound()->assertExactJson(contractFixture($fixture));
})->with([
    'service' => ['services/web-design', 'getService/404.json', Service::class, 'slug', 'web-design'],
    'sub-service' => ['services/web-development/cms', 'getSubService/404.json', SubService::class, 'slug', 'cms'],
    'case study' => ['case-studies/d2c-skincare', 'getCaseStudy/404.json', CaseStudy::class, 'slug', 'd2c-skincare'],
    'insight' => ['insights/service-pages', 'getInsight/404.json', Insight::class, 'slug', 'service-pages'],
    'legal' => ['legal/terms', 'getLegalPage/404.json', LegalPage::class, 'slug', 'terms'],
]);

it('answers 404 for a draft page', function () {
    seedLiveSite();
    Page::query()->where('key', 'about')->firstOrFail()->forceFill(['status' => ContentStatus::Draft])->save();

    apiGet('pages/about')->assertNotFound()->assertJsonPath('detail', 'No published page has this key.');
});

it('answers 404 for a sub-service under the wrong or an unpublished service', function () {
    seedLiveSite();

    apiGet('services/branding/cms')->assertNotFound()->assertExactJson(contractFixture('getSubService/404.json'));

    Service::query()->where('slug', 'web-development')->firstOrFail()->forceFill(['status' => ContentStatus::Draft])->save();
    apiGet('services/web-development/cms')->assertNotFound()->assertExactJson(contractFixture('getSubService/404.json'));
});

it('does not serve a hub as a page', function () {
    seedLiveSite();

    apiGet('pages/services-hub')->assertNotFound()->assertJsonPath('type', 'https://gigastacktechnology.in/problems/not-found');
});

it('needs the content:read ability', function () {
    seedLiveSite();

    apiGet('pages/home', [ApiAbility::EnquiriesCreate])->assertForbidden();
});

it('answers a problem 404 for a slug that does not match the pattern', function () {
    seedLiveSite();

    apiGet('insights/Not_A_Slug')->assertNotFound()->assertJsonPath('type', 'https://gigastacktechnology.in/problems/not-found');
});

it('answers 404 for a Published row whose published payload is empty', function () {
    seedLiveSite();
    Service::query()->where('slug', 'web-design')->firstOrFail()->forceFill(['published' => null])->save();

    apiGet('services/web-design')->assertNotFound()->assertExactJson(contractFixture('getService/404.json'));
    expect(array_column(apiGet('services')->assertOk()->json('items'), 'slug'))->not->toContain('web-design');
});
