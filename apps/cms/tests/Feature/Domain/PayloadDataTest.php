<?php

use App\Domain\Content\Data\AboutPageData;
use App\Domain\Content\Data\CaseStudiesHubData;
use App\Domain\Content\Data\CaseStudyData;
use App\Domain\Content\Data\ContentBlockHeadingData;
use App\Domain\Content\Data\HomePageData;
use App\Domain\Content\Data\InsightData;
use App\Domain\Content\Data\InsightsHubData;
use App\Domain\Content\Data\LegalPageData;
use App\Domain\Content\Data\PageData;
use App\Domain\Content\Data\ServiceData;
use App\Domain\Content\Data\ServicesHubData;
use App\Domain\Content\Data\SubServiceData;
use App\Domain\Content\Data\SubServiceSectionOfferData;
use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Content\Enums\OfferTier;
use App\Domain\Content\Enums\SubServiceLayout;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;

/**
 * C1: the laravel-data payloads generated from packages/contracts (pnpm cms:data). Every content
 * fixture validates and round-trips through its Data class unchanged; the contract's limits reject
 * what the screens reject.
 */
function contractFixture(string $path): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 5).'/packages/contracts/fixtures/'.$path), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * @return array<string, array{class-string<Data>, string, string|null}>
 */
function contentFixtures(): array
{
    $roots = [
        'getPage' => PageData::class,
        'getLegalPage' => LegalPageData::class,
        'getService' => ServiceData::class,
        'getSubService' => SubServiceData::class,
        'getCaseStudy' => CaseStudyData::class,
        'getInsight' => InsightData::class,
    ];
    $cases = [];
    foreach ($roots as $operation => $class) {
        foreach (glob(dirname(__DIR__, 5)."/packages/contracts/fixtures/{$operation}/*.json") as $file) {
            if (str_starts_with(basename($file), '4')) {
                continue;
            }
            $cases["{$operation}/".basename($file)] = [$class, "{$operation}/".basename($file), null];
        }
    }
    $cases['listServices hub'] = [ServicesHubData::class, 'listServices/default.json', 'hub'];
    $cases['listCaseStudies hub'] = [CaseStudiesHubData::class, 'listCaseStudies/default.json', 'hub'];
    $cases['listInsights hub'] = [InsightsHubData::class, 'listInsights/default.json', 'hub'];

    return $cases;
}

dataset('content fixtures', contentFixtures());

it('covers every content fixture', function () {
    expect(contentFixtures())->toHaveCount(3 + 2 + 5 + 27 + 3 + 3 + 3);
});

it('validates and round-trips :dataset unchanged', function (string $class, string $path, ?string $key) {
    $payload = $key === null ? contractFixture($path) : contractFixture($path)[$key];

    expect(fn () => $class::validate($payload))->not->toThrow(ValidationException::class);

    $data = $class::from($payload);

    expect($data)->toBeInstanceOf($class)
        ->and($data->toArray())->toEqual($payload)
        ->and(json_decode(json_encode($data, JSON_THROW_ON_ERROR), true))->toEqual($payload);
})->with('content fixtures');

it('picks the page class from the key and the block class from the type', function () {
    expect(PageData::from(contractFixture('getPage/home.json')))->toBeInstanceOf(HomePageData::class)
        ->and(PageData::from(contractFixture('getPage/about.json')))->toBeInstanceOf(AboutPageData::class);

    $blocks = InsightData::from(contractFixture('getInsight/mobile-performance.json'))->blocks;

    expect(collect($blocks)->map(fn ($block) => $block::class)->unique()->values()->all())
        ->toContain(ContentBlockHeadingData::class);
});

it('casts layout, topic and offer tiers to the domain enums', function () {
    $sub = SubServiceData::from(contractFixture('getSubService/brand-identity.json'));
    $insight = InsightData::from(contractFixture('getInsight/mobile-performance.json'));
    $offer = collect(SubServiceData::from(contractFixture('getSubService/seo-ai-optimization.json'))->sections)
        ->first(fn ($section) => $section instanceof SubServiceSectionOfferData);

    expect($sub->layout)->toBeInstanceOf(SubServiceLayout::class)
        ->and($insight->topic)->toBeInstanceOf(InsightTopic::class)
        ->and($offer?->linkedOffer)->toBeInstanceOf(OfferTier::class);
});

/**
 * @param  array<string, mixed>  $payload
 * @return array<string, mixed>
 */
function withValue(array $payload, string $path, mixed $value): array
{
    Arr::set($payload, $path, $value);

    return $payload;
}

it('rejects :dataset', function (string $class, string $path, Closure $change, string $error) {
    $payload = $change(contractFixture($path));
    $error = str_replace(['{faq}', '{offer}'], [
        (string) collect($payload['sections'] ?? [])->search(fn ($s) => ($s['type'] ?? null) === 'faq'),
        (string) collect($payload['sections'] ?? [])->search(fn ($s) => ($s['type'] ?? null) === 'offer'),
    ], $error);

    try {
        $class::validate($payload);
        $this->fail('The payload validated.');
    } catch (ValidationException $e) {
        expect($e->errors())->toHaveKey($error);
    }
})->with([
    'a 61-character meta title' => [ServiceData::class, 'getService/branding.json', fn ($p) => withValue($p, 'seo.metaTitle', str_repeat('a', 61)), 'seo.metaTitle'],
    'a 161-character meta description' => [InsightData::class, 'getInsight/mobile-performance.json', fn ($p) => withValue($p, 'seo.metaDescription', str_repeat('a', 161)), 'seo.metaDescription'],
    'a slug that is not lower-case words and hyphens' => [CaseStudyData::class, 'getCaseStudy/d2c-skincare.json', fn ($p) => withValue($p, 'slug', 'D2C Skincare'), 'slug'],
    'an empty title' => [LegalPageData::class, 'getLegalPage/privacy-policy.json', fn ($p) => withValue($p, 'title', ''), 'title'],
    'a missing nullable key' => [ServiceData::class, 'getService/branding.json', fn ($p) => Arr::except($p, 'seo.metaTitle'), 'seo.metaTitle'],
    'an effective date that is not Y-m-d' => [LegalPageData::class, 'getLegalPage/privacy-policy.json', fn ($p) => withValue($p, 'effectiveDate', '1 March 2026'), 'effectiveDate'],
    'an unknown topic' => [InsightData::class, 'getInsight/mobile-performance.json', fn ($p) => withValue($p, 'topic', 'design'), 'topic'],
    'an unverified result' => [CaseStudyData::class, 'getCaseStudy/d2c-skincare.json', fn ($p) => withValue($p, 'results.0.verified', false), 'results.0.verified'],
    'more than 8 FAQs' => [SubServiceData::class, 'getSubService/brand-identity.json', function ($p) {
        $index = collect($p['sections'])->search(fn ($s) => $s['type'] === 'faq');

        return withValue($p, "sections.{$index}.items", array_fill(0, 9, ['question' => 'Q?', 'answer' => 'A.']));
    }, 'sections.{faq}.items'],
    'an empty offer point' => [SubServiceData::class, 'getSubService/seo-ai-optimization.json', function ($p) {
        $index = collect($p['sections'])->search(fn ($s) => $s['type'] === 'offer');

        return withValue($p, "sections.{$index}.points", ['']);
    }, 'sections.{offer}.points.0'],
    'a block of an unknown type' => [InsightData::class, 'getInsight/mobile-performance.json', fn ($p) => withValue($p, 'blocks.0.type', 'video'), 'blocks.0.type'],
]);

it('accepts an empty alt text and an empty optional list, as the contract does', function () {
    $payload = withValue(contractFixture('getCaseStudy/d2c-skincare.json'), 'featuredImage.alt', '');
    $payload = withValue($payload, 'gallery', []);

    expect(fn () => CaseStudyData::validate($payload))->not->toThrow(ValidationException::class)
        ->and(CaseStudyData::from($payload)->featuredImage->alt)->toBe('');
});
