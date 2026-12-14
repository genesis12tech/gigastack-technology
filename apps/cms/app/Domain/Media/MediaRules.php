<?php

namespace App\Domain\Media;

/**
 * What the media library accepts (FR-C08): JPG, PNG or WebP up to 5 MB. The type is read from the
 * file's content, not its name.
 */
final class MediaRules
{
    public const string MESSAGE = 'Use JPG, PNG or WebP up to 5 MB.';

    public const int MAX_KILOBYTES = 5120;

    /**
     * @return list<string>
     */
    public static function upload(): array
    {
        return ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.self::MAX_KILOBYTES];
    }
}
