<?php

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;

/**
 * Each content type's preview type, website address and cache tags (contract x-cache-tags; website routes).
 */
it('knows where each page lives and what to refresh', function (string $key, string $path) {
    $page = Page::factory()->make(['key' => $key]);

    expect($page->previewType())->toBe('page')
        ->and($page->websitePath())->toBe($path)
        ->and($page->cacheTags())->toBe(['page:'.$key, 'sitemap']);
})->with([
    ['home', '/'], ['about', '/about'], ['contact', '/contact'],
    ['services-hub', '/services'], ['case-studies-hub', '/case-studies'], ['insights-hub', '/insights'],
]);

it('knows where the other content types live and what to refresh', function () {
    $service = Service::factory()->create(['slug' => 'web-design']);
    $sub = SubService::factory()->create(['service_id' => $service->getKey(), 'slug' => 'wordpress']);

    expect(LegalPage::factory()->make(['slug' => 'terms'])->previewType())->toBe('legal')
        ->and(LegalPage::factory()->make(['slug' => 'terms'])->websitePath())->toBe('/terms')
        ->and(LegalPage::factory()->make(['slug' => 'terms'])->cacheTags())->toBe(['legal:terms', 'sitemap'])
        ->and($service->previewType())->toBe('service')
        ->and($service->websitePath())->toBe('/services/web-design')
        ->and($service->cacheTags())->toBe(['service:web-design', 'services', 'navigation', 'sitemap'])
        ->and($sub->previewType())->toBe('sub-service')
        ->and($sub->websitePath())->toBe('/services/web-design/wordpress')
        ->and($sub->cacheTags())->toBe(['sub-service:wordpress', 'service:web-design', 'services', 'navigation', 'sitemap'])
        ->and(CaseStudy::factory()->make(['slug' => 'accounting'])->websitePath())->toBe('/case-studies/accounting')
        ->and(CaseStudy::factory()->make(['slug' => 'accounting'])->cacheTags())->toBe(['case-study:accounting', 'case-studies', 'page:home', 'sitemap'])
        ->and(Insight::factory()->make(['slug' => 'x'])->previewType())->toBe('insight');
});
