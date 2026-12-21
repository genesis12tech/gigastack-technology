<?php

use App\Domain\Content\Models\Insight;
use App\Domain\Media\Actions\RemoveMedia;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\RelinkMedia;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Spatie\MediaLibrary\Conversions\ConversionCollection;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

/*
| Live pages never point at a deleted image, get the WebP sizes once they exist, and an editor's newer
| save is never overwritten by a background relink (FR-C08, final review of C5).
*/

beforeEach(function () {
    $this->freezeSecond();
    fakeMediaDisk();
    Queue::fake();
    config(['cms.website_url' => 'https://web.test', 'cms.revalidate_secret' => 'shh']);
    Http::fake(['web.test/api/revalidate' => Http::response(['revalidated' => [], 'now' => now()->toIso8601String()])]);
    $this->user = User::factory()->create();
    $this->asset = MediaAsset::factory()->withFile(width: 2000, height: 1000, name: 'photo.png')->create();
    $this->insight = Insight::factory()->create(['draft' => contractFixture('getInsight/service-pages.json')]);
    $this->withImage = [...$this->insight->draft, 'featuredImage' => $this->asset->toMedia('Desk')];
});

function makeSizes(MediaAsset $asset): void
{
    foreach (MediaAsset::WIDTHS as $width) {
        $asset->original()?->markAsConversionGenerated("w{$width}");
    }
}

it('refuses to publish an image that was purged while the editor still had it in the form', function () {
    app(SaveDraft::class)->handle($this->insight, $this->withImage);
    app(RemoveMedia::class)->handle($this->asset, $this->user);
    $this->travel(31)->seconds();
    $this->artisan('media:purge')->assertSuccessful();

    // The editor's open form still holds the image and is saved on Publish.
    app(SaveDraft::class)->handle($this->insight->fresh(), $this->withImage);

    expect(fn () => app(PublishContent::class)->handle($this->insight->fresh(), $this->user))
        ->toThrow(ValidationException::class, 'The image in Featured image was removed. Choose another image.');
});

it('does not purge an image a published page uses, even if it was removed', function () {
    app(SaveDraft::class)->handle($this->insight, $this->withImage);
    app(PublishContent::class)->handle($this->insight->fresh(), $this->user);
    $this->asset->delete(); // removed in the instant before the publish committed
    $this->travel(31)->seconds();

    $this->artisan('media:purge')->assertSuccessful();

    expect(MediaAsset::withTrashed()->find($this->asset->id))->not->toBeNull()
        ->and($this->asset->original()?->getPath())->toBeFile();
});

it('saves a library image with the sizes that exist, keeping its alt text', function () {
    makeSizes($this->asset);

    // The form got the Media object before the queued sizes were made.
    app(SaveDraft::class)->handle($this->insight, [...$this->withImage, 'featuredImage' => [...$this->withImage['featuredImage'], 'srcset' => [], 'alt' => 'Kept']]);

    $image = $this->insight->fresh()->draft['featuredImage'];
    expect(array_column($image['srcset'], 'width'))->toBe([480, 960, 1600])
        ->and($image['alt'])->toBe('Kept');
});

it('keeps an edit saved while a relink was running', function () {
    app(SaveDraft::class)->handle($this->insight, $this->withImage);
    makeSizes($this->asset);

    $edited = false;
    Event::listen('eloquent.retrieved: '.Insight::class, function (Insight $loaded) use (&$edited) {
        if (! $edited) {
            $edited = true;
            DB::table('insights')->where('id', $loaded->getKey())->update(['draft->title' => 'Edited meanwhile']);
        }
    });

    app(RelinkMedia::class)->handle($this->asset->fresh());

    $draft = $this->insight->fresh()->draft;
    expect($draft['title'])->toBe('Edited meanwhile')
        ->and(array_column($draft['featuredImage']['srcset'], 'width'))->toBe([480, 960, 1600]);
});

it('refreshes the website as soon as a queued conversion relinks a live page', function () {
    config(['cms.revalidate_secret' => '']); // the publish itself does not call the website
    app(SaveDraft::class)->handle($this->insight, $this->withImage);
    app(PublishContent::class)->handle($this->insight->fresh(), $this->user);
    config(['cms.revalidate_secret' => 'shh']);
    makeSizes($this->asset);

    event(new ConversionHasBeenCompletedEvent(
        $this->asset->original(),
        ConversionCollection::createForMedia($this->asset->original() ?? throw new LogicException)->getByName('w2400'),
    ));

    // A queue worker never "terminates", so the refresh cannot wait for the end of the request.
    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'revalidate'));
});
