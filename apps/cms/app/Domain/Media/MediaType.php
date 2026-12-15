<?php

namespace App\Domain\Media;

/**
 * A file's type from its content, never its name: JPG, PNG, WebP or GIF by their image headers, SVG by an
 * <svg> root near the start, MP4 by its ftyp box.
 */
final class MediaType
{
    public const string SVG = 'image/svg+xml';

    public const string MP4 = 'video/mp4';

    /** The types the media library converts to WebP. */
    public const array RASTER = ['image/jpeg', 'image/png', 'image/webp'];

    public static function of(string $path): ?string
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }
        $head = (string) file_get_contents($path, false, null, 0, 2048);
        if (strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp') {
            return self::MP4;
        }
        if (self::looksLikeSvg($head)) {
            return self::SVG;
        }
        $info = @getimagesize($path);

        return $info === false ? null : $info['mime'];
    }

    private static function looksLikeSvg(string $head): bool
    {
        $text = ltrim(preg_replace('/^\xEF\xBB\xBF/', '', $head) ?? '');
        $text = (string) preg_replace('/^(<\?xml[^>]*\?>|<!--.*?-->|\s+)+/s', '', $text);

        return preg_match('/^(<!DOCTYPE\s+svg[^>]*>\s*)?<svg[\s>]/i', $text) === 1
            || preg_match('/^<!DOCTYPE\s+svg/i', $text) === 1;
    }
}
