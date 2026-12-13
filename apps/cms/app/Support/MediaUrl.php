<?php

namespace App\Support;

/**
 * Where the CMS loads a payload image from. Payload media URLs are website paths (/images/…) until the
 * media library (C5) stores uploads; those load from the website.
 */
final class MediaUrl
{
    public static function to(string $url): string
    {
        return str_starts_with($url, '/') && ! str_starts_with($url, '//')
            ? rtrim((string) config('cms.website_url'), '/').$url
            : $url;
    }
}
