<?php

use App\Domain\Content\Models\Insight;
use App\Domain\Media\Actions\RemoveMedia;
use App\Domain\Media\Actions\RestoreMedia;
use App\Domain\Media\MediaInUse;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\Actions\PublishContent;
use App\Domain\Publishing\Actions\SaveDraft;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/*
| Removing an image (FR-C08): refused while a published page uses it; otherwise soft-deleted, with Undo
| for 30 seconds, then purged (files deleted, draft references cleared).
*/

beforeEach(function () {
    // deleted_at is stored to the second; a whole-second clock keeps the 29 s / 31 s checks exact.
    $this->freezeSecond();
    fakeMediaDisk();
    $this->user = User::factory()->create();
    $this->asset = MediaAsset::factory()->withFile(name: 'photo.png')->create();
    $this->insight = Insight::factory()->create(['draft' => contractFixture('getInsight/service-pages.json')]);
    app(SaveDraft::class)->handle($this->insight, [...$this->insight->draft, 'featuredImage' => $this->asset->toMedia('Desk')]);
});

it('refuses to remove an image a published page uses', function () {
    app(PublishContent::class)->handle($this->insight->fresh(), $this->user);

    expect(fn () => app(RemoveMedia::class)->handle($this->asset, $this->user))
        ->toThrow(MediaInUse::class, 'photo.png is used on 1 published page. Choose another image there first.')
        ->and($this->asset->fresh()->trashed())->toBeFalse();
});

it('says pages when more than one published page uses the image', function () {
    app(PublishContent::class)->handle($this->insight->fresh(), $this->user);
    $other = Insight::factory()->create(['draft' => [...contractFixture('getInsight/service-pages.json'), 'slug' => 'other']]);
    app(SaveDraft::class)->handle($other, [...$other->draft, 'featuredImage' => $this->asset->toMedia('Desk')]);
    app(PublishContent::class)->handle($other->fresh(), $this->user);

    expect(fn () => app(RemoveMedia::class)->handle($this->asset, $this->user))
        ->toThrow(MediaInUse::class, 'photo.png is used on 2 published pages. Choose another image there first.');
});

it('removes an image only drafts use, and Undo within 30 s restores it', function () {
    app(RemoveMedia::class)->handle($this->asset, $this->user);
    expect($this->asset->fresh()->trashed())->toBeTrue();

    $this->travel(29)->seconds();

    expect(app(RestoreMedia::class)->handle($this->asset->id, $this->user))->toBeTrue()
        ->and($this->asset->fresh()->trashed())->toBeFalse()
        ->and($this->asset->fresh()->pagesCount())->toBe(1);
});

it('purges after 30 s: files gone, drafts cleared, Undo refused', function () {
    app(RemoveMedia::class)->handle($this->asset, $this->user);
    $this->travel(31)->seconds();

    $this->artisan('media:purge')->assertSuccessful();

    expect(MediaAsset::withTrashed()->find($this->asset->id))->toBeNull()
        ->and(Storage::disk('media')->allFiles())->toBe([])
        ->and($this->insight->fresh()->draft['featuredImage'])->toBeNull()
        ->and(app(RestoreMedia::class)->handle($this->asset->id, $this->user))->toBeFalse();
});

it('refuses Undo after 30 s even before the purge runs', function () {
    app(RemoveMedia::class)->handle($this->asset, $this->user);
    $this->travel(31)->seconds();

    expect(app(RestoreMedia::class)->handle($this->asset->id, $this->user))->toBeFalse()
        ->and($this->asset->fresh()->trashed())->toBeTrue();
});

it('keeps a removal younger than 30 s through a purge', function () {
    app(RemoveMedia::class)->handle($this->asset, $this->user);
    $this->travel(10)->seconds();

    $this->artisan('media:purge')->assertSuccessful();

    expect(MediaAsset::withTrashed()->find($this->asset->id)?->trashed())->toBeTrue()
        ->and($this->asset->original()?->getPath())->toBeFile();
});

it('refuses Undo twice without error', function () {
    app(RemoveMedia::class)->handle($this->asset, $this->user);

    expect(app(RestoreMedia::class)->handle($this->asset->id, $this->user))->toBeTrue()
        ->and(app(RestoreMedia::class)->handle($this->asset->id, $this->user))->toBeFalse();
});

it('refuses to publish a page whose image was removed', function () {
    app(RemoveMedia::class)->handle($this->asset, $this->user);

    try {
        app(PublishContent::class)->handle($this->insight->fresh(), $this->user);
        $this->fail('Publish was not refused.');
    } catch (ValidationException $e) {
        expect($e->errors())->toBe(['featuredImage' => ['The image in Featured image was removed. Choose another image.']]);
    }
    expect($this->insight->fresh()->published)->toBeNull();
});
