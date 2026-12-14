<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/*
| Real image files for media tests (FR-C08), drawn with GD so the mime type comes from the content.
*/

/**
 * Writes an image of the given size and type to a temporary file and returns its path.
 * $padTo pads the file with trailing bytes (ignored by decoders) to an exact size.
 *
 * @param  positive-int  $width
 * @param  positive-int  $height
 * @param  'png'|'jpg'|'webp'|'gif'  $type
 */
function mediaImage(int $width = 1200, int $height = 800, string $type = 'png', ?int $padTo = null): string
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 40, 90, 160));
    $path = tempnam(sys_get_temp_dir(), 'media').'.'.$type;

    match ($type) {
        'png' => imagepng($image, $path),
        'jpg' => imagejpeg($image, $path),
        'webp' => imagewebp($image, $path),
        'gif' => imagegif($image, $path),
    };

    if ($padTo !== null) {
        $size = (int) filesize($path);
        if ($padTo > $size) {
            file_put_contents($path, str_repeat("\0", $padTo - $size), FILE_APPEND);
        }
    }

    return $path;
}

/**
 * A named test fixture as an uploaded file. Names describe the content, e.g. jpeg-named.txt is a JPEG.
 */
function uploaded(string $name): UploadedFile
{
    $path = match ($name) {
        'photo.jpg', 'jpeg-named.txt' => mediaImage(type: 'jpg'),
        'photo.png' => mediaImage(),
        'photo.webp' => mediaImage(type: 'webp'),
        'anim.gif' => mediaImage(type: 'gif'),
        'exactly-5mb.png' => mediaImage(padTo: 5 * 1024 * 1024),
        'five-mb-plus-one-byte.png' => mediaImage(padTo: 5 * 1024 * 1024 + 1),
        'text-named.png' => tap(tempnam(sys_get_temp_dir(), 'media'), fn (string $p) => file_put_contents($p, 'not an image')),
        default => throw new InvalidArgumentException("No media fixture called {$name}"),
    };

    return new UploadedFile($path, $name, null, null, true);
}

function fixturePath(string $name): string
{
    return uploaded($name)->getPathname();
}

/**
 * Fakes the media disk while keeping its absolute URL, as the real disk has.
 */
function fakeMediaDisk(): void
{
    Storage::fake('media', ['url' => config('filesystems.disks.media.url')]);
}
