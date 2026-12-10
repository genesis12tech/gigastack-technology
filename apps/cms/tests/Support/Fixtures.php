<?php

use App\Domain\Content\Data\CaseStudiesHubData;
use App\Domain\Content\Data\CaseStudyData;
use App\Domain\Content\Data\InsightData;
use App\Domain\Content\Data\InsightsHubData;
use App\Domain\Content\Data\LegalPageData;
use App\Domain\Content\Data\PageData;
use App\Domain\Content\Data\ServiceData;
use App\Domain\Content\Data\ServicesHubData;
use App\Domain\Content\Data\SubServiceData;
use Spatie\LaravelData\Data;

/**
 * Helpers for the contract fixtures in packages/contracts/fixtures, shared by the CMS tests.
 */
function fixturesPath(string $path = ''): string
{
    return dirname(__DIR__, 4).'/packages/contracts/fixtures/'.$path;
}

/**
 * A fixture decoded to an array, e.g. contractFixture('getPage/home.json').
 *
 * @return array<string, mixed>
 */
function contractFixture(string $path): array
{
    return json_decode((string) file_get_contents(fixturesPath($path)), true, flags: JSON_THROW_ON_ERROR);
}

/**
 * Every content payload fixture (404 responses excluded), with its Data class and, for the hubs,
 * the key of the list response that holds it.
 *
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
        foreach (glob(fixturesPath("{$operation}/*.json")) ?: [] as $file) {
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

/**
 * The payload a content fixture case holds.
 *
 * @return array<string, mixed>
 */
function contentPayload(string $path, ?string $key): array
{
    $fixture = contractFixture($path);

    return $key === null ? $fixture : $fixture[$key];
}
