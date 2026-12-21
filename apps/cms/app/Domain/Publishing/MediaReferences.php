<?php

namespace App\Domain\Publishing;

/**
 * The contract's Media objects ({url, width, height, alt, srcset}) inside a content payload, found by
 * shape wherever they sit: hero.image, featuredImage, seo.socialImage, gallery.1 and so on.
 */
final class MediaReferences
{
    private const array KEYS = ['alt', 'height', 'srcset', 'url', 'width'];

    /**
     * @param  array<array-key, mixed>  $payload
     * @return array<string, array<string, mixed>> dotted path => Media object
     */
    public static function find(array $payload, string $prefix = ''): array
    {
        $found = [];
        foreach ($payload as $key => $value) {
            if (! is_array($value)) {
                continue;
            }
            $path = $prefix.$key;
            if (self::isMedia($value)) {
                $found[$path] = $value;
            } else {
                $found = [...$found, ...self::find($value, $path.'.')];
            }
        }

        return $found;
    }

    /**
     * Calls $change for every Media object; null clears an object field or drops a list item.
     *
     * @param  array<array-key, mixed>  $payload
     * @param  callable(array<string, mixed>, string): ?array<string, mixed>  $change
     * @return array<array-key, mixed>
     */
    public static function replace(array $payload, callable $change, string $prefix = ''): array
    {
        $isList = array_is_list($payload);
        $dropped = false;

        foreach ($payload as $key => $value) {
            if (! is_array($value)) {
                continue;
            }
            $path = $prefix.$key;
            if (! self::isMedia($value)) {
                $payload[$key] = self::replace($value, $change, $path.'.');

                continue;
            }
            $new = $change($value, $path);
            if ($new === null && $isList) {
                unset($payload[$key]);
                $dropped = true;
            } else {
                $payload[$key] = $new;
            }
        }

        return $dropped ? array_values($payload) : $payload;
    }

    /**
     * The editor's name for an image field, for messages: Featured image, Social image, Gallery image 2.
     */
    public static function label(string $path): string
    {
        return match (true) {
            $path === 'seo.socialImage' => 'Social image',
            (bool) preg_match('/^gallery\.(\d+)$/', $path, $m) => 'Gallery image '.((int) $m[1] + 1),
            default => 'Featured image',
        };
    }

    /**
     * @param  array<array-key, mixed>  $value
     */
    public static function isMedia(array $value): bool
    {
        $keys = array_keys($value);
        sort($keys);

        return $keys === self::KEYS && is_string($value['url']);
    }
}
