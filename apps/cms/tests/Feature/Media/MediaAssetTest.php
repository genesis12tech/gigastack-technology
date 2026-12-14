<?php

use App\Domain\Media\Models\MediaAsset;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\Conversions\Jobs\PerformConversionsJob;

/*
| Media assets on spatie/laravel-medialibrary (FR-C08): the original is kept and four WebP sizes
| are made on the queue.
*/

beforeEach(fn () => Storage::fake('media'));

it('queues the four WebP conversions and keeps the original', function () {
    Queue::fake();
    $asset = MediaAsset::factory()->withFile(width: 3000, height: 2000)->create();

    Queue::assertPushed(PerformConversionsJob::class);
    expect($asset->original()?->getPath())->toBeFile()
        ->and($asset->original()?->getMediaConversionNames())->toBe(['w480', 'w960', 'w1600', 'w2400']);
});

it('makes WebP files no wider than each size, never wider than the original', function () {
    $asset = MediaAsset::factory()->withFile(width: 1200, height: 800)->create();
    $media = $asset->original();

    expect(getimagesize($media->getPath('w960'))[0])->toBe(960)
        ->and(mime_content_type($media->getPath('w960')))->toBe('image/webp')
        ->and(getimagesize($media->getPath('w1600'))[0])->toBe(1200)
        ->and($media->getPath())->toBeFile();
});

it('records width, height, type and size from the file', function () {
    $asset = MediaAsset::factory()->withFile(width: 640, height: 480, type: 'jpg', name: 'desk.jpg')->create();

    expect($asset->only(['width', 'height', 'mime_type', 'original_name']))
        ->toBe(['width' => 640, 'height' => 480, 'mime_type' => 'image/jpeg', 'original_name' => 'desk.jpg'])
        ->and($asset->size_bytes)->toBe($asset->original()?->size);
});
