<?php

use App\Domain\Media\Mp4Duration;

/*
| The hero video's length (under 20 seconds), read from the MP4's moov/mvhd box with no dependency.
*/

it('reads the duration from mvhd version 0 and version 1', function () {
    expect(Mp4Duration::seconds(mp4File(3)))->toBe(3.0)
        ->and(Mp4Duration::seconds(mp4File(25, version: 1)))->toBe(25.0)
        ->and(Mp4Duration::seconds(mp4File(19.5, padTo: 40_000)))->toBe(19.5);
});

it('answers null for a truncated or non-MP4 file, without an exception', function (string $path) {
    expect(Mp4Duration::seconds($path))->toBeNull();
})->with([
    'cut inside moov' => fn () => mp4File(3, cutAt: 60),
    'cut after ftyp' => fn () => mp4File(3, cutAt: 24),
    'an image' => fn () => mediaImage(20, 20),
    'missing' => fn () => sys_get_temp_dir().'/no-such-video.mp4',
]);
