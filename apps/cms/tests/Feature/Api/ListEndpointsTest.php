<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\SubService;

it('serves each list as its fixture', function (string $path, string $fixture) {
    seedLiveSite();

    apiGet($path)->assertOk()->assertExactJson(contractFixture($fixture));
})->with([
    'services' => ['services', 'listServices/default.json'],
    'case studies' => ['case-studies', 'listCaseStudies/default.json'],
    'insights' => ['insights', 'listInsights/default.json'],
]);

it('leaves a draft case study out, and an industry only it had', function () {
    seedLiveSite();
    CaseStudy::query()->where('slug', 'd2c-skincare')->update(['status' => ContentStatus::Draft]);

    $list = apiGet('case-studies')->assertOk()->json();

    expect(array_column($list['items'], 'slug'))->toBe(['accounting-firm', 'logistics-saas'])
        ->and($list['filters']['industries'])->toBe(['Professional services', 'B2B SaaS'])
        ->and($list['filters']['services'])->toBe(['web-design', 'web-development', 'digital-marketing']);
});

it('falls back to the context as the summary when a case study has no stored card', function () {
    seedLiveSite();
    $study = CaseStudy::query()->where('slug', 'accounting-firm')->firstOrFail();
    $study->forceFill(['card' => null])->save();

    $item = apiGet('case-studies')->assertOk()->json('items.0');

    expect($item['summary'])->toBe($study->published['context'])
        ->and($item['image'])->toBe($study->published['featuredImage']);
});

it('lists a newly published insight dated today first', function () {
    seedLiveSite();
    $draft = contractFixture('getInsight/service-pages.json');
    $draft['slug'] = 'brand-new';
    $draft['href'] = '/insights/brand-new';
    $draft['publishedOn'] = now()->toDateString();
    Insight::factory()->published()->create(['slug' => 'brand-new', 'draft' => $draft, 'published' => $draft, 'topic' => 'marketing']);

    $items = apiGet('insights')->assertOk()->json('items');

    expect($items[0]['slug'])->toBe('brand-new')
        ->and($items[0]['publishedOn'])->toBe(now()->toDateString());
});

it('leaves an unpublished sub-service out of its pillar', function () {
    seedLiveSite();
    SubService::query()->where('slug', 'mean-stack')->update(['status' => ContentStatus::Draft]);

    $subs = collect(apiGet('services')->assertOk()->json('items'))->firstWhere('slug', 'web-development')['subServices'];

    expect(array_column($subs, 'slug'))->not->toContain('mean-stack')->toContain('mern-stack');
});

it('answers 404 for a list whose hub page is a draft', function (string $path, string $hub) {
    seedLiveSite();
    Page::query()->where('key', $hub)->update(['status' => ContentStatus::Draft]);

    apiGet($path)->assertNotFound()->assertJson([
        'type' => 'https://gigastacktechnology.in/problems/not-found',
        'title' => 'Not found',
        'detail' => 'This page is not published.',
    ]);
})->with([
    'services' => ['services', 'services-hub'],
    'case studies' => ['case-studies', 'case-studies-hub'],
    'insights' => ['insights', 'insights-hub'],
]);

it('leaves a draft insight out, and its topic when it was the only one', function () {
    seedLiveSite();
    Insight::query()->where('slug', 'service-pages')->update(['status' => ContentStatus::Draft]);

    $list = apiGet('insights')->assertOk()->json();

    expect(array_column($list['items'], 'slug'))->toBe(['enquiry-form-fixes', 'mobile-performance'])
        ->and($list['topics'])->toBe(['web-design', 'development']);
});
