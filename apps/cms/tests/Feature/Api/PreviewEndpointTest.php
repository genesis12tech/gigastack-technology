<?php

use App\Domain\Content\Models\CaseStudy;
use App\Domain\Content\Models\Insight;
use App\Domain\Content\Models\LegalPage;
use App\Domain\Content\Models\Page;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Domain\Identity\Enums\ApiAbility;
use App\Domain\Publishing\PreviewUrl;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * The path and signed query of a preview request.
 */
function previewPath(string $type, string $id, ?int $expires = null, ?string $signatureFor = null): string
{
    $expires ??= now()->addMinutes(PreviewUrl::MINUTES)->getTimestamp();
    $signature = app(PreviewUrl::class)->signature($type, $signatureFor ?? $id, $expires);

    return "preview/{$type}/{$id}?".http_build_query(['expires' => $expires, 'signature' => $signature]);
}

it('serves the draft, not the published payload, of each content type', function (string $type, string $model, array $where) {
    seedLiveSite();
    /** @var Model&Publishable $item */
    $item = $model::query()->where($where)->firstOrFail();
    $draft = $item->getAttribute('draft');
    $draft['previewMarker'] = 'edited in the CMS';
    $item->forceFill(['draft' => $draft])->save();

    $response = apiGet(previewPath($type, (string) $item->getKey()))->assertOk();

    $response->assertExactJson($draft);
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->headers->has('ETag'))->toBeFalse()
        ->and($item->getAttribute('published'))->not->toHaveKey('previewMarker');
})->with([
    'page' => ['page', Page::class, ['key' => 'about']],
    'legal' => ['legal', LegalPage::class, []],
    'service' => ['service', Service::class, []],
    'sub-service' => ['sub-service', SubService::class, []],
    'case study' => ['case-study', CaseStudy::class, []],
    'insight' => ['insight', Insight::class, []],
]);

it('serves the home page draft as the preview fixture', function () {
    seedLiveSite();
    $home = Page::query()->where('key', 'home')->firstOrFail();

    apiGet(previewPath('page', (string) $home->getKey()))->assertOk()->assertExactJson(contractFixture('getPreview/default.json'));
});

it('refuses a signature made for another id, an expired link and a missing query', function () {
    seedLiveSite();
    $home = Page::query()->where('key', 'home')->firstOrFail();
    $other = Page::query()->where('key', 'about')->firstOrFail();
    $id = (string) $home->getKey();

    $paths = [
        'another id' => previewPath('page', $id, null, (string) $other->getKey()),
        'expired' => previewPath('page', $id, now()->subMinute()->getTimestamp()),
        'no query' => "preview/page/{$id}",
        'non-integer expires' => "preview/page/{$id}?expires=soon&signature=abc",
        'wrong type' => previewPath('legal', $id, null),
    ];

    foreach ($paths as $name => $path) {
        $response = apiGet($path);
        expect($response->getStatusCode())->toBe($name === 'wrong type' ? 404 : 403, $name);
        if ($name !== 'wrong type') {
            $response->assertHeader('Content-Type', 'application/problem+json')
                ->assertJsonPath('type', 'https://gigastacktechnology.in/problems/forbidden')
                ->assertJsonPath('detail', 'This preview link is invalid or has expired.');
        }
    }
});

it('answers 404 for a valid signature with no row, a hub page, or an unknown type', function () {
    seedLiveSite();
    $hub = Page::query()->where('key', 'services-hub')->firstOrFail();
    $ghost = (string) Str::ulid();

    apiGet(previewPath('page', $ghost))->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('detail', 'Nothing to preview at this address.');
    apiGet(previewPath('page', (string) $hub->getKey()))->assertNotFound()
        ->assertJsonPath('detail', 'Nothing to preview at this address.');
    apiGet(previewPath('widget', $ghost))->assertNotFound()
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('refuses a link signed for another type, even with the same id', function () {
    seedLiveSite();
    $home = Page::query()->where('key', 'home')->firstOrFail();
    $id = (string) $home->getKey();
    $expires = now()->addMinutes(PreviewUrl::MINUTES)->getTimestamp();
    $signedForPage = app(PreviewUrl::class)->signature('page', $id, $expires);

    apiGet("preview/legal/{$id}?".http_build_query(['expires' => $expires, 'signature' => $signedForPage]))
        ->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('refuses a token that only holds enquiries:create', function () {
    seedLiveSite();
    $home = Page::query()->where('key', 'home')->firstOrFail();

    apiGet(previewPath('page', (string) $home->getKey()), [ApiAbility::EnquiriesCreate])->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json');
});

it('serves a link only for the exact id it was signed for, so an upper-cased id is refused', function () {
    seedLiveSite();
    $home = Page::query()->where('key', 'home')->firstOrFail();
    $id = (string) $home->getKey();

    expect($id)->toBe(strtolower($id));

    apiGet(previewPath('page', $id))->assertOk();
    apiGet(previewPath('page', strtoupper($id), null, $id))->assertForbidden()
        ->assertHeader('Content-Type', 'application/problem+json')
        ->assertJsonPath('detail', 'This preview link is invalid or has expired.');
});
