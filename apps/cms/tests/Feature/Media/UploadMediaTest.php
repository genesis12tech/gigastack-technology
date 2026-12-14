<?php

use App\Domain\Content\Data\MediaData;
use App\Domain\Media\Actions\AddMediaAsset;
use App\Domain\Media\MediaRules;
use App\Domain\Media\Models\MediaAsset;
use Illuminate\Support\Facades\Queue;

/*
| Upload limits (JPG, PNG or WebP up to 5 MB, judged by content) and the contract's Media object
| { url, width, height, alt, srcset[] } (FR-C08).
*/

beforeEach(fn () => fakeMediaDisk());

it('accepts JPG, PNG and WebP by content, up to exactly 5 MB', function (string $file) {
    expect(validator(['file' => uploaded($file)], ['file' => MediaRules::upload()])->passes())->toBeTrue();
})->with(['photo.jpg', 'photo.png', 'photo.webp', 'jpeg-named.txt', 'exactly-5mb.png']);

it('refuses other types and anything over 5 MB', function (string $file) {
    expect(validator(['file' => uploaded($file)], ['file' => MediaRules::upload()])->fails())->toBeTrue();
})->with(['anim.gif', 'text-named.png', 'five-mb-plus-one-byte.png']);

it('adds an uploaded file with its size, type and dimensions', function () {
    $asset = app(AddMediaAsset::class)->handle(mediaImage(800, 600, 'jpg'), 'Team photo.jpg', null);

    expect($asset->only(['original_name', 'mime_type', 'width', 'height']))
        ->toBe(['original_name' => 'Team photo.jpg', 'mime_type' => 'image/jpeg', 'width' => 800, 'height' => 600])
        ->and($asset->size_bytes)->toBeGreaterThan(0)
        ->and($asset->original()?->getPath())->toBeFile();
});

it('gives a Media object the contract accepts', function () {
    $media = MediaAsset::factory()->withFile(width: 2000, height: 1000)->create()->toMedia('A studio wall');

    expect(fn () => MediaData::validate($media))->not->toThrow(Throwable::class)
        ->and($media['alt'])->toBe('A studio wall')
        ->and($media['width'])->toBe(2000)
        ->and($media['url'])->toStartWith('http')
        ->and(array_column($media['srcset'], 'width'))->toBe([480, 960, 1600]);
});

it('gives a small image an empty srcset', function () {
    expect(MediaAsset::factory()->withFile(width: 300, height: 200)->create()->toMedia('x')['srcset'])->toBe([]);
});

it('leaves sizes that are not made yet out of the srcset', function () {
    Queue::fake();
    $media = MediaAsset::factory()->withFile(width: 2000, height: 1000)->create()->toMedia('x');

    expect($media['srcset'])->toBe([]);
});

it('finds an asset by its URL, removed ones too', function () {
    $asset = MediaAsset::factory()->withFile()->create();
    $url = $asset->url();
    $asset->delete();

    expect(MediaAsset::findByUrl($url)?->id)->toBe($asset->id)
        ->and(MediaAsset::findByUrl('/images/abc.png'))->toBeNull();
});

it('stores awkward names safely and keeps them findable', function () {
    $asset = app(AddMediaAsset::class)->handle(fixturePath('photo.png'), 'Café menu (final).png', null);
    $long = app(AddMediaAsset::class)->handle(fixturePath('photo.png'), str_repeat('a', 300).'.png', null);

    expect($asset->original_name)->toBe('Café menu (final).png')
        ->and($asset->original()?->file_name)->toBe('cafe-menu-final.png')
        ->and(mb_strlen($long->original_name))->toBe(255);
});
