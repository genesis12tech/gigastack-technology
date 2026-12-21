<?php

namespace App\Domain\Media;

/**
 * A file's type from its content, never its name: JPG, PNG, WebP or GIF by their image headers, SVG by an
 * <svg> root near the start, MP4 by its ftyp box and brand.
 */
final class MediaType
{
    public const string SVG = 'image/svg+xml';

    public const string MP4 = 'video/mp4';

    /** ftyp brands of MP4 video (ISO base media and MPEG-4). */
    private const array MP4_BRANDS = ['isom', 'iso2', 'iso4', 'iso5', 'iso6', 'mp41', 'mp42', 'avc1', 'dash', 'M4V '];

    /** The types the media library converts to WebP. */
    public const array RASTER = ['image/jpeg', 'image/png', 'image/webp'];

    public static function of(string $path): ?string
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }
        $head = (string) file_get_contents($path, false, null, 0, 2048);
        if (strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp') {
            return self::isMp4Brand($head) ? self::MP4 : null;
        }
        if (self::looksLikeSvg($head)) {
            return self::SVG;
        }
        $info = @getimagesize($path);

        return $info === false ? null : $info['mime'];
    }

    /**
     * An ftyp box whose major or a compatible brand is MP4's: QuickTime (qt), 3GP and HEIF/AVIF share the box
     * but aren't MP4 video the website can play.
     */
    private static function isMp4Brand(string $head): bool
    {
        $size = min(strlen($head), max(16, (int) (unpack('N', substr($head, 0, 4)) ?: [1 => 0])[1]));
        $brands = [substr($head, 8, 4), ...str_split(substr($head, 16, max(0, $size - 16)), 4)];

        return array_intersect($brands, self::MP4_BRANDS) !== [];
    }

    private static function looksLikeSvg(string $head): bool
    {
        $text = ltrim(preg_replace('/^\xEF\xBB\xBF/', '', $head) ?? '');
        $text = (string) preg_replace('/^(<\?xml[^>]*\?>|<!--.*?-->|\s+)+/s', '', $text);

        return preg_match('/^(<!DOCTYPE\s+svg[^>]*>\s*)?<svg[\s>]/i', $text) === 1
            || preg_match('/^<!DOCTYPE\s+svg/i', $text) === 1;
    }
}
