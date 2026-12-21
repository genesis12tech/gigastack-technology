<?php

use App\Domain\Content\Models\Page;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\MediaReferences;
use App\Domain\Publishing\PayloadModels;
use Database\Seeders\MediaLibrarySeeder;
use Illuminate\Support\Facades\Queue;

/*
| The website's images come into the media library (product owner, 2026-12-14): every /images/… file the
| seeded content uses is decoded from reference/website, added, and the content points at it (FR-C08).
*/

beforeEach(function () {
    fakeMediaDisk();
    Queue::fake();
    seedLiveSite();
});

/**
 * @return list<string>
 */
function websiteImageUrls(): array
{
    $urls = [];
    foreach (PayloadModels::ALL as $model) {
        foreach ($model::query()->get() as $item) {
            foreach (['draft', 'published'] as $column) {
                foreach (MediaReferences::find((array) $item->getAttribute($column)) as $media) {
                    if (str_starts_with((string) $media['url'], '/images/')) {
                        $urls[] = (string) $media['url'];
                    }
                }
            }
        }
    }

    return array_values(array_unique($urls));
}

it('imports every website image the content uses and points the content at it', function () {
    $before = websiteImageUrls();
    $hero = Page::query()->where('key', 'home')->firstOrFail()->published['hero']['image'];

    $this->seed(MediaLibrarySeeder::class);

    $newHero = Page::query()->where('key', 'home')->firstOrFail()->published['hero']['image'];
    expect(MediaAsset::query()->count())->toBe(count($before))
        ->and(websiteImageUrls())->toBe([])
        ->and($newHero['url'])->toContain('/storage/media/')
        ->and($newHero['alt'])->toBe($hero['alt'])
        ->and(MediaAsset::findByUrl($newHero['url'])?->pagesCount())->toBeGreaterThanOrEqual(1)
        ->and(MediaAsset::findByUrl($newHero['url'])?->original_name)->toBe(basename($hero['url']));
});

it('does not import twice', function () {
    $this->seed(MediaLibrarySeeder::class);
    $count = MediaAsset::query()->count();

    $this->seed(MediaLibrarySeeder::class);

    expect(MediaAsset::query()->count())->toBe($count);
});
