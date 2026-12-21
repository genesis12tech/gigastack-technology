<?php

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\Page;
use App\Domain\Identity\Enums\ApiAbility;
use App\Domain\Publishing\PreviewUrl;
use App\Domain\Settings\Models\SiteSettingsVersion;
use Database\Seeders\RedirectSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Osteel\OpenApi\Testing\ValidatorBuilder;
use Osteel\OpenApi\Testing\ValidatorInterface;
use Symfony\Component\HttpFoundation\Response;

/*
| Helpers for the contract suite (tests/Contract): every response is validated against
| packages/contracts/openapi/openapi.yaml and, where a fixture exists, compared with it (FR-A01-FR-A04, NFR-12).
| Names are prefixed `contract` because Pest test files share one global function namespace.
*/

/**
 * The spec validator, built once per process from the split spec (osteel resolves the path-file $refs).
 */
function contractValidator(): ValidatorInterface
{
    static $validator = null;

    return $validator ??= ValidatorBuilder::fromYamlFile(base_path('../../packages/contracts/openapi/openapi.yaml'))->getValidator();
}

/**
 * Validate a response against the spec's operation. The path is templated and without /api/v1.
 *
 * @param  TestResponse<Response>  $response
 */
function assertContract(TestResponse $response, string $specPath, string $method): void
{
    expect(contractValidator()->validate($response->baseResponse, $specPath, $method))->toBeTrue();
}

/**
 * The live site, plus the redirects and both legal pages published (D12).
 */
function seedContractSite(): void
{
    seedLiveSite();
    app(RedirectSeeder::class)->setContainer(app())->__invoke();
    publishSeededLegalPages();
}

/**
 * A request to /api/v1 with no token at all.
 *
 * @param  array<string, mixed>  $body
 * @return TestResponse<Response>
 */
function contractRequestWithoutToken(string $method, string $path, array $body = []): TestResponse
{
    $request = Request::create(
        '/api/v1/'.ltrim($path, '/'),
        $method,
        $method === 'GET' ? $body : [],
        [],
        [],
        ['CONTENT_TYPE' => 'application/json'],
        $method === 'GET' ? null : json_encode($body, JSON_THROW_ON_ERROR),
    );
    $request->headers->add(['Accept' => 'application/json']);
    app('auth')->forgetGuards();

    return TestResponse::fromBaseResponse(app()->handle($request));
}

/**
 * The preview path (under /api/v1) of an item, signed for ten minutes, or with a signature that does not match.
 */
function contractPreviewPath(string $type, string $id, bool $badSignature = false): string
{
    $expires = now()->addMinutes(PreviewUrl::MINUTES)->getTimestamp();
    $signature = $badSignature ? 'tampered' : app(PreviewUrl::class)->signature($type, $id, $expires);

    return "preview/{$type}/{$id}?".http_build_query(['expires' => $expires, 'signature' => $signature]);
}

/**
 * Every operation's cases. Each (method, specPath, status) in the spec needs at least one row; the
 * coverage test fails when a spec status has none.
 *
 * `path` is under /api/v1 (a preview path holds the {id} placeholder); `fixture` is compared with the body.
 *
 * @return list<array{label: string, op: string, method: string, specPath: string, path: string, status: int, fixture: ?string}>
 */
function contractCases(): array
{
    $cases = [];
    $add = function (string $op, string $method, string $specPath, string $path, int $status, ?string $fixture = null, string $name = '') use (&$cases): void {
        $cases[] = [
            'label' => trim("{$op} {$status} {$name}"),
            'op' => $op, 'method' => $method, 'specPath' => $specPath, 'path' => $path, 'status' => $status, 'fixture' => $fixture,
        ];
    };
    /** The statuses every authenticated read has besides its 200 rows and its own 404. */
    $guards = function (string $op, string $specPath, string $path, ?string $notFoundPath = null, ?string $notFoundFixture = null) use ($add): void {
        $add($op, 'GET', $specPath, $path, 304);
        $add($op, 'GET', $specPath, $path, 401);
        $add($op, 'GET', $specPath, $path, 403);
        $add($op, 'GET', $specPath, $notFoundPath ?? $path, 404, $notFoundFixture);
    };

    // Site endpoints: 404 until the settings are first published.
    $add('getHealth', 'GET', '/health', 'health', 200, 'getHealth/default.json');
    foreach ([
        'getSettings' => ['/settings', 'settings', 'getSettings/default.json'],
        'getNavigation' => ['/navigation', 'navigation', 'getNavigation/default.json'],
        'listRedirects' => ['/redirects', 'redirects', 'listRedirects/default.json'],
        'getSitemap' => ['/sitemap', 'sitemap', 'getSitemap/default.json'],
    ] as $op => [$specPath, $path, $fixture]) {
        $add($op, 'GET', $specPath, $path, 200, $fixture);
        $guards($op, $specPath, $path);
    }

    // Pages: the 404 is the About page set back to Draft.
    foreach (['home', 'about', 'contact'] as $key) {
        $add('getPage', 'GET', '/pages/{key}', "pages/{$key}", 200, "getPage/{$key}.json", $key);
    }
    $guards('getPage', '/pages/{key}', 'pages/home', 'pages/about');

    // Legal pages, services, sub-services, case studies and insights: an unknown slug is the 404.
    foreach (['privacy-policy', 'terms'] as $slug) {
        $add('getLegalPage', 'GET', '/legal/{slug}', "legal/{$slug}", 200, "getLegalPage/{$slug}.json", $slug);
    }
    $guards('getLegalPage', '/legal/{slug}', 'legal/terms', 'legal/nope', 'getLegalPage/404.json');

    foreach (['branding', 'digital-marketing', 'mobile-app-development', 'web-design', 'web-development'] as $slug) {
        $add('getService', 'GET', '/services/{pillar}', "services/{$slug}", 200, "getService/{$slug}.json", $slug);
    }
    $guards('getService', '/services/{pillar}', 'services/web-design', 'services/nope', 'getService/404.json');

    $subServices = glob(fixturesPath('getSubService/*.json')) ?: [];
    sort($subServices);
    foreach ($subServices as $file) {
        $name = basename($file);
        if ($name === '404.json') {
            continue;
        }
        $fixture = contractFixture("getSubService/{$name}");
        $add('getSubService', 'GET', '/services/{pillar}/{slug}', "services/{$fixture['pillar']}/{$fixture['slug']}", 200, "getSubService/{$name}", $name);
    }
    $guards('getSubService', '/services/{pillar}/{slug}', 'services/web-development/cms', 'services/web-development/nope', 'getSubService/404.json');

    foreach (['accounting-firm', 'd2c-skincare', 'logistics-saas'] as $slug) {
        $add('getCaseStudy', 'GET', '/case-studies/{slug}', "case-studies/{$slug}", 200, "getCaseStudy/{$slug}.json", $slug);
    }
    $guards('getCaseStudy', '/case-studies/{slug}', 'case-studies/accounting-firm', 'case-studies/nope', 'getCaseStudy/404.json');

    foreach (['enquiry-form-fixes', 'mobile-performance', 'service-pages'] as $slug) {
        $add('getInsight', 'GET', '/insights/{slug}', "insights/{$slug}", 200, "getInsight/{$slug}.json", $slug);
    }
    $guards('getInsight', '/insights/{slug}', 'insights/service-pages', 'insights/nope', 'getInsight/404.json');

    // Lists: the 404 is the hub page set to Draft.
    foreach ([
        'listServices' => ['/services', 'services'],
        'listCaseStudies' => ['/case-studies', 'case-studies'],
        'listInsights' => ['/insights', 'insights'],
    ] as $op => [$specPath, $path]) {
        $add($op, 'GET', $specPath, $path, 200, "{$op}/default.json");
        $guards($op, $specPath, $path);
    }

    // Preview: signed link of the home page; 404 for a well-formed id with no row.
    $add('getPreview', 'GET', '/preview/{type}/{id}', 'preview/page/{id}', 200, 'getPreview/default.json');
    foreach ([401, 403, 404] as $status) {
        $add('getPreview', 'GET', '/preview/{type}/{id}', 'preview/page/{id}', $status);
    }

    // Enquiries.
    $add('createEnquiry', 'POST', '/enquiries', 'enquiries', 201);
    $add('createEnquiry', 'POST', '/enquiries', 'enquiries', 401);
    $add('createEnquiry', 'POST', '/enquiries', 'enquiries', 403);
    $add('createEnquiry', 'POST', '/enquiries', 'enquiries', 422, 'createEnquiry/422.json');
    $add('createEnquiry', 'POST', '/enquiries', 'enquiries', 429, 'createEnquiry/429.json');

    return $cases;
}

/**
 * The cases keyed by label, as a Pest dataset of one argument.
 *
 * @return array<string, array{array<string, mixed>}>
 */
function contractCaseDataset(): array
{
    $dataset = [];
    foreach (contractCases() as $case) {
        $dataset[$case['label']] = [$case];
    }

    return $dataset;
}

/**
 * Put the state a 404 case needs in place (the unknown-slug cases need none).
 *
 * @param  array<string, mixed>  $case
 */
function contractMakeNotFound(array $case): void
{
    match ($case['op']) {
        'getSettings', 'getNavigation', 'listRedirects', 'getSitemap' => SiteSettingsVersion::query()->delete(),
        'getPage' => Page::query()->where('key', 'about')->update(['status' => ContentStatus::Draft]),
        'listServices' => Page::query()->where('key', 'services-hub')->update(['status' => ContentStatus::Draft]),
        'listCaseStudies' => Page::query()->where('key', 'case-studies-hub')->update(['status' => ContentStatus::Draft]),
        'listInsights' => Page::query()->where('key', 'insights-hub')->update(['status' => ContentStatus::Draft]),
        default => null,
    };
}

/**
 * Seed the site, get the state the case's status needs, call the endpoint and return the response.
 *
 * @param  array<string, mixed>  $case
 * @return TestResponse<Response>
 */
function contractRespond(array $case): TestResponse
{
    seedContractSite();
    $status = $case['status'];
    $path = $case['path'];

    if ($case['op'] === 'createEnquiry') {
        return contractRespondToEnquiry($status);
    }

    if ($case['op'] === 'getPreview') {
        $home = (string) Page::query()->where('key', 'home')->firstOrFail()->getKey();
        $id = $status === 404 ? (string) Str::ulid() : $home;
        $path = contractPreviewPath('page', $id, badSignature: $status === 403);
    }

    return match ($status) {
        401 => contractRequestWithoutToken('GET', $path),
        403 => $case['op'] === 'getPreview' ? apiGet($path) : apiGet($path, [ApiAbility::EnquiriesCreate]),
        404 => (function () use ($case, $path) {
            contractMakeNotFound($case);

            return apiGet($path);
        })(),
        304 => apiGet($path, headers: ['If-None-Match' => (string) apiGet($path)->headers->get('ETag')]),
        default => apiGet($path),
    };
}

/**
 * @return TestResponse<Response>
 */
function contractRespondToEnquiry(int $status): TestResponse
{
    Queue::fake();
    RateLimiter::clear('enquiries');
    cache()->flush();
    $request = contractFixture('createEnquiry/request.json');

    return match ($status) {
        401 => contractRequestWithoutToken('POST', 'enquiries', $request),
        403 => apiPost('enquiries', $request, [ApiAbility::ContentRead]),
        422 => apiPost('enquiries', ['name' => '', 'email' => '', 'phone' => 'abc', 'city' => str_repeat('c', 61), 'service' => '', 'message' => '']),
        429 => (function () use ($request) {
            $headers = ['X-Forwarded-For' => '203.0.113.77'];
            foreach (range(1, 10) as $ignored) {
                apiPost('enquiries', $request, headers: $headers)->assertCreated();
            }

            return apiPost('enquiries', $request, headers: $headers);
        })(),
        default => apiPost('enquiries', $request),
    };
}

/**
 * The sitemap's lastModified is the publish date, which seeding sets to today; the fixture is frozen (D13).
 *
 * @param  list<array<string, mixed>>  $entries
 * @return list<array<string, mixed>>
 */
function contractNormaliseSitemap(array $entries, string $lastModified): array
{
    return array_map(fn (array $entry): array => ['lastModified' => $lastModified] + $entry, $entries);
}
