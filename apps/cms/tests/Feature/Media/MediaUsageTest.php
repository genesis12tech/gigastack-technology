<?php

use App\Domain\Content\Models\Insight;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Media\Models\MediaUsage;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Domain\Publishing\Actions\UnpublishContent;
use App\Domain\Publishing\MediaReferences;
use App\Models\User;

/*
| Where library images are used (FR-C08): media_usages follows each item's draft and published payloads,
| so the library can say "used in N pages" and refuse to remove images live on the website.
*/

beforeEach(fn () => fakeMediaDisk());

function insightUsing(MediaAsset $asset, string $alt = 'Desk'): Insight
{
    $insight = Insight::factory()->create(['draft' => contractFixture('getInsight/service-pages.json')]);
    app(SaveDraft::class)->handle($insight, [...$insight->draft, 'featuredImage' => $asset->toMedia($alt)]);

    return $insight->fresh();
}

it('finds Media objects with their paths, in objects and lists', function () {
    $media = ['url' => 'u', 'width' => 1, 'height' => 1, 'alt' => '', 'srcset' => []];
    $payload = ['hero' => ['image' => $media], 'gallery' => [$media, $media], 'seo' => ['socialImage' => null], 'title' => 'x'];

    expect(array_keys(MediaReferences::find($payload)))->toBe(['hero.image', 'gallery.0', 'gallery.1']);
});

it('replaces or clears Media objects, dropping cleared list items', function () {
    $media = ['url' => 'u', 'width' => 1, 'height' => 1, 'alt' => '', 'srcset' => []];
    $payload = ['featuredImage' => $media, 'gallery' => [$media, [...$media, 'url' => 'keep']]];

    $result = MediaReferences::replace($payload, fn (array $m): ?array => $m['url'] === 'keep' ? $m : null);

    expect($result)->toBe(['featuredImage' => null, 'gallery' => [[...$media, 'url' => 'keep']]]);
});

it('records where a saved draft uses an image, as a draft use', function () {
    $asset = MediaAsset::factory()->withFile()->create();
    insightUsing($asset);

    expect($asset->usages()->where('state', 'draft')->pluck('field')->all())->toBe(['featuredImage'])
        ->and($asset->pagesCount())->toBe(1)
        ->and($asset->publishedPagesCount())->toBe(0);
});

it('counts pages, not fields: hero and social image on one page is 1 page', function () {
    $asset = MediaAsset::factory()->withFile()->create();
    $insight = insightUsing($asset);
    app(SaveDraft::class)->handle($insight, [...$insight->draft, 'seo' => [...$insight->draft['seo'], 'socialImage' => $asset->toMedia('Desk')]]);

    expect($asset->usages()->count())->toBe(2)
        ->and($asset->pagesCount())->toBe(1);
});

it('counts each page that uses the image', function () {
    $asset = MediaAsset::factory()->withFile()->create();
    insightUsing($asset);
    insightUsing($asset);

    expect($asset->pagesCount())->toBe(2);
});

it('adds published uses on publish and drops them on unpublish', function () {
    $user = User::factory()->create();
    $asset = MediaAsset::factory()->withFile()->create();
    $insight = insightUsing($asset);

    app(PublishContent::class)->handle($insight, $user);
    expect($asset->publishedPagesCount())->toBe(1);

    app(UnpublishContent::class)->handle($insight->fresh(), $user);
    expect($asset->publishedPagesCount())->toBe(0)
        ->and($asset->usages()->where('state', 'draft')->count())->toBe(1);
});

it('drops the use when the draft stops using the image', function () {
    $asset = MediaAsset::factory()->withFile()->create();
    $insight = insightUsing($asset);

    app(SaveDraft::class)->handle($insight, [...$insight->draft, 'featuredImage' => null]);

    expect($asset->usages()->count())->toBe(0);
});

it('ignores website paths that are not library images', function () {
    Insight::factory()->create(['draft' => contractFixture('getInsight/service-pages.json')]);
    $insight = Insight::query()->firstOrFail();

    app(SaveDraft::class)->handle($insight, $insight->draft);

    expect(MediaUsage::query()->count())->toBe(0);
});
