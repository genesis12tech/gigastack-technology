<?php

use App\Domain\Content\Data\CaseStudiesHubData;
use App\Domain\Content\Data\CaseStudyData;
use App\Domain\Content\Data\ContactPageData;
use App\Domain\Content\Data\HomePageData;
use App\Domain\Content\Data\InsightData;
use App\Domain\Content\Data\InsightsHubData;
use App\Domain\Content\Data\LegalPageData;
use App\Domain\Content\Data\ServiceData;
use App\Domain\Content\Data\ServicesHubData;
use App\Domain\Content\Data\SubServiceData;
use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Publishing\HasDraftAndPublished;
use App\Models\User;

/**
 * C1: HasDraftAndPublished. Every publishable model keeps its draft and published payloads as JSON
 * arrays and reads them back as the contract's Data class for that model (pages by key).
 */
function payload(string $path): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 5).'/packages/contracts/fixtures/'.$path), true, flags: JSON_THROW_ON_ERROR);
}

it('is used by every publishable content model', function (string $class) {
    expect(class_uses_recursive($class))->toContain(HasDraftAndPublished::class);
})->with([Page::class, LegalPage::class, Service::class, SubService::class, CaseStudy::class, Insight::class]);

it('reads :dataset as its Data class', function (Closure $make, string $path, ?string $key, string $data) {
    $content = $key === null ? payload($path) : payload($path)[$key];
    $model = $make($content);

    expect($model->payloadClass())->toBe($data)
        ->and($model->fresh()->draftData())->toBeInstanceOf($data)
        ->and($model->fresh()->draftData()->toArray())->toEqual($content);
})->with([
    'the home page' => [fn ($c) => Page::factory()->create(['key' => 'home', 'draft' => $c]), 'getPage/home.json', null, HomePageData::class],
    'the contact page' => [fn ($c) => Page::factory()->create(['key' => 'contact', 'draft' => $c]), 'getPage/contact.json', null, ContactPageData::class],
    'the services hub' => [fn ($c) => Page::factory()->create(['key' => 'services-hub', 'draft' => $c]), 'listServices/default.json', 'hub', ServicesHubData::class],
    'the case studies hub' => [fn ($c) => Page::factory()->create(['key' => 'case-studies-hub', 'draft' => $c]), 'listCaseStudies/default.json', 'hub', CaseStudiesHubData::class],
    'the insights hub' => [fn ($c) => Page::factory()->create(['key' => 'insights-hub', 'draft' => $c]), 'listInsights/default.json', 'hub', InsightsHubData::class],
    'a legal page' => [fn ($c) => LegalPage::factory()->create(['draft' => $c]), 'getLegalPage/terms.json', null, LegalPageData::class],
    'a service' => [fn ($c) => Service::factory()->create(['draft' => $c]), 'getService/branding.json', null, ServiceData::class],
    'a sub-service' => [fn ($c) => SubService::factory()->create(['draft' => $c]), 'getSubService/wordpress.json', null, SubServiceData::class],
    'a case study' => [fn ($c) => CaseStudy::factory()->create(['draft' => $c]), 'getCaseStudy/accounting-firm.json', null, CaseStudyData::class],
    'an insight' => [fn ($c) => Insight::factory()->create(['draft' => $c]), 'getInsight/service-pages.json', null, InsightData::class],
]);

it('refuses a page key it has no payload for', function () {
    expect(fn () => Page::factory()->make(['key' => 'pricing'])->payloadClass())
        ->toThrow(DomainException::class, 'pricing');
});

it('fills the draft from a Data object as a plain JSON array', function () {
    $content = payload('getInsight/mobile-performance.json');
    $insight = Insight::factory()->create();

    $insight->fillDraft(InsightData::from($content))->save();

    expect($insight->fresh()->draft)->toEqual($content)
        ->and($insight->fresh()->getRawOriginal('draft'))->not->toContain('App\\\\Domain');
});

it('refuses a draft of another model\'s payload', function () {
    $page = Page::factory()->make(['key' => 'home']);

    expect(fn () => $page->fillDraft(ContactPageData::from(payload('getPage/contact.json'))))
        ->toThrow(InvalidArgumentException::class, HomePageData::class);
});

it('has no published payload until it is published', function () {
    $content = payload('getCaseStudy/d2c-skincare.json');
    $draft = CaseStudy::factory()->create(['draft' => $content]);
    $live = CaseStudy::factory()->published(User::factory()->create())->create(['draft' => $content, 'published' => $content]);

    expect($draft->isPublished())->toBeFalse()
        ->and($draft->publishedData())->toBeNull()
        ->and($live->isPublished())->toBeTrue()
        ->and($live->fresh()->publishedData())->toBeInstanceOf(CaseStudyData::class)
        ->and($live->fresh()->publishedData()->toArray())->toEqual($content)
        ->and(CaseStudy::query()->publishedOnly()->pluck('id')->all())->toBe([$live->id]);
});

it('keeps the shared casts and relations on every publishable model', function () {
    $user = User::factory()->create();
    $service = Service::factory()->published($user)->create();

    expect($service->fresh()->status)->toBe(ContentStatus::Published)
        ->and($service->fresh()->published_at)->toBeInstanceOf(DateTimeInterface::class)
        ->and($service->fresh()->publishedBy->is($user))->toBeTrue()
        ->and($service->revisions()->count())->toBe(0);
});
