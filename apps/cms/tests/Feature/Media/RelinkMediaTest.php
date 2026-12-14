<?php

use App\Domain\Content\Models\Insight;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\RelinkMedia;
use App\Domain\Publishing\Actions\RevalidateFrontend;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

/*
| Once an image's WebP sizes exist (they are made on the queue), the pages that use it get the sizes in
| their Media objects, keeping their alt text, and the website refreshes them (FR-C08).
*/

beforeEach(function () {
    fakeMediaDisk();
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
});

it('fills the srcset of published and draft pages once the sizes exist, keeping the alt text', function () {
    Queue::fake();
    $asset = MediaAsset::factory()->withFile(width: 2000, height: 1000)->create();
    $insight = Insight::factory()->create(['draft' => contractFixture('getInsight/service-pages.json')]);
    app(SaveDraft::class)->handle($insight, [...$insight->draft, 'featuredImage' => $asset->toMedia('A studio wall')]);
    app(PublishContent::class)->handle($insight->fresh(), User::factory()->create());
    expect($insight->fresh()->published['featuredImage']['srcset'])->toBe([]);

    // The queued conversions run.
    foreach (MediaAsset::WIDTHS as $width) {
        $asset->original()?->markAsConversionGenerated("w{$width}");
    }
    $changed = app(RelinkMedia::class)->handle($asset->fresh());
    app(RevalidateFrontend::class)->flush();

    $fresh = $insight->fresh();
    expect($changed)->toBe(1)
        ->and(array_column($fresh->published['featuredImage']['srcset'], 'width'))->toBe([480, 960, 1600])
        ->and($fresh->published['featuredImage']['alt'])->toBe('A studio wall')
        ->and($fresh->draft['featuredImage'])->toBe($fresh->published['featuredImage']);
    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'revalidate'));
});

it('runs when the last conversion finishes', function () {
    $asset = MediaAsset::factory()->withFile(width: 2000, height: 1000)->create(); // sync queue: conversions run now
    $insight = Insight::factory()->create(['draft' => contractFixture('getInsight/service-pages.json')]);
    $stale = [...$asset->toMedia('Desk'), 'srcset' => []];
    app(SaveDraft::class)->handle($insight, [...$insight->draft, 'featuredImage' => $stale]);

    event(new ConversionHasBeenCompletedEvent(
        $asset->original(),
        ConversionCollection::createForMedia($asset->original() ?? throw new LogicException)->getByName('w2400'),
    ));

    expect(array_column($insight->fresh()->draft['featuredImage']['srcset'], 'width'))->toBe([480, 960, 1600]);
});

it('moves pages from a website path to the library image', function () {
    $asset = MediaAsset::factory()->withFile()->create();
    $insight = Insight::factory()->create(['draft' => contractFixture('getInsight/service-pages.json')]);

    app(RelinkMedia::class)->handle($asset, '/images/162b09d806f6f942.jpg');

    $image = $insight->fresh()->draft['featuredImage'];
    expect($image['url'])->toBe($asset->url())
        ->and($image['alt'])->toBe('Printed page layouts with highlighted headings and pen annotations')
        ->and($asset->pagesCount())->toBe(1);
});
