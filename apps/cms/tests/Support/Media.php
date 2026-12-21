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

/**
 * Writes a minimal MP4 (ftyp + moov/mvhd, mvhd version 0 or 1) lasting $seconds and returns its path.
 * $padTo pads it with an mdat box to an exact size; $cutAt truncates the file after that many bytes; $brand
 * is the ftyp brand ('qt  ' makes a QuickTime movie).
 */
function mp4File(float $seconds, int $version = 0, ?int $padTo = null, ?int $cutAt = null, string $brand = 'isom'): string
{
    $timescale = 1000;
    $duration = (int) round($seconds * $timescale);
    $box = fn (string $type, string $body): string => pack('N', 8 + strlen($body)).$type.$body;
    $rest = pack('N', 0x00010000).pack('n', 0x0100).str_repeat("\0", 10).str_repeat("\0", 36).str_repeat("\0", 24).pack('N', 2);
    $mvhd = $version === 1
        ? "\1\0\0\0".pack('J', 0).pack('J', 0).pack('N', $timescale).pack('J', $duration).$rest
        : "\0\0\0\0".pack('N', 0).pack('N', 0).pack('N', $timescale).pack('N', $duration).$rest;
    $bytes = $box('ftyp', $brand.pack('N', 512).($brand === 'isom' ? 'isommp41' : $brand)).$box('moov', $box('mvhd', $mvhd));
    if ($padTo !== null && $padTo > strlen($bytes) + 8) {
        $bytes .= $box('mdat', str_repeat("\0", $padTo - strlen($bytes) - 8));
    }
    if ($cutAt !== null) {
        $bytes = substr($bytes, 0, $cutAt);
    }
    $path = tempnam(sys_get_temp_dir(), 'video').'.mp4';
    file_put_contents($path, $bytes);

    return $path;
}

/**
 * SVG documents for the sanitiser: clean, or carrying one kind of active content.
 */
function svgDocument(string $kind = 'clean'): string
{
    $open = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="240" height="64" viewBox="0 0 240 64">';
    $body = '<defs><linearGradient id="g"><stop offset="0" stop-color="#9601EF"/></linearGradient></defs><rect width="240" height="64" fill="url(#g)"/><use href="#g"/>';

    return match ($kind) {
        'clean' => $open.$body.'<image href="data:image/png;base64,iVBORw0KGgo=" width="1" height="1"/></svg>',
        'script' => $open.$body.'<script>alert(1)</script></svg>',
        'onload' => str_replace('<svg ', '<svg onload="alert(1)" ', $open).$body.'</svg>',
        'foreign' => $open.$body.'<foreignObject width="10" height="10"><div xmlns="http://www.w3.org/1999/xhtml">x</div></foreignObject></svg>',
        'external' => $open.$body.'<image href="https://evil.example/x.png" width="1" height="1"/></svg>',
        'javascript' => $open.$body.'<a xlink:href="javascript:alert(1)"><text>x</text></a></svg>',
        'entity' => '<?xml version="1.0"?><!DOCTYPE svg [<!ENTITY x "y">]>'.$open.$body.'</svg>',
        'style' => $open.$body.'<style>@import url(https://evil.example/a.css);</style></svg>',
        default => throw new InvalidArgumentException("No SVG called {$kind}"),
    };
}

/** An SVG document as an uploaded file, named $as (a .png name tests that the content decides). */
function svgUpload(string $kind = 'clean', string $as = 'logo.svg'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($as, svgDocument($kind));
}
