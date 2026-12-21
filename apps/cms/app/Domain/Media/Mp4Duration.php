<?php

namespace App\Domain\Media;

/**
 * The length of an MP4 in seconds, read from its moov/mvhd box (versions 0 and 1) without a dependency.
 * Anything it cannot read — not an MP4, a box that runs past the end of the file, no mvhd — is null.
 */
final class Mp4Duration
{
    public static function seconds(string $path): ?float
    {
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return null;
        }

        try {
            $size = (int) filesize($path);
            $moov = self::findBox($handle, 0, $size, 'moov');
            if ($moov === null) {
                return null;
            }
            $mvhd = self::findBox($handle, $moov[0], $moov[1], 'mvhd');

            return $mvhd === null ? null : self::readMvhd($handle, $mvhd[0], $mvhd[1]);
        } finally {
            fclose($handle);
        }
    }

    /**
     * Walks the boxes between $start and $end for $type.
     *
     * @param  resource  $handle
     * @return array{0: int, 1: int}|null the box body's start and end
     */
    private static function findBox($handle, int $start, int $end, string $type): ?array
    {
        $at = $start;
        while ($at + 8 <= $end) {
            $header = self::read($handle, $at, 8);
            if ($header === null) {
                return null;
            }
            $boxSize = self::number('N', substr($header, 0, 4));
            $boxType = substr($header, 4, 4);
            $headerSize = 8;
            if ($boxSize === 1) {
                $large = self::read($handle, $at + 8, 8);
                if ($large === null) {
                    return null;
                }
                $boxSize = self::number('J', $large);
                $headerSize = 16;
            } elseif ($boxSize === 0) {
                $boxSize = $end - $at;
            }
            if ($boxSize < $headerSize || $at + $boxSize > $end) {
                return null;
            }
            if ($boxType === $type) {
                return [$at + $headerSize, $at + $boxSize];
            }
            $at += $boxSize;
        }

        return null;
    }

    /**
     * @param  resource  $handle
     */
    private static function readMvhd($handle, int $start, int $end): ?float
    {
        $version = self::read($handle, $start, 1);
        if ($version === null) {
            return null;
        }
        $long = ord($version) === 1;
        $length = $long ? 32 : 20;
        if ($start + $length > $end) {
            return null;
        }
        $fields = self::read($handle, $start, $length);
        if ($fields === null) {
            return null;
        }
        $timescale = self::number('N', substr($fields, $long ? 20 : 12, 4));
        $duration = $long ? self::number('J', substr($fields, 24, 8)) : self::number('N', substr($fields, 16, 4));

        return $timescale > 0 ? round($duration / $timescale, 3) : null;
    }

    /** An unsigned big-endian integer, or 0 when the bytes cannot be unpacked. */
    private static function number(string $format, string $bytes): int
    {
        $values = unpack($format, $bytes);

        return $values === false ? 0 : (int) $values[1];
    }

    /**
     * @param  resource  $handle
     */
    private static function read($handle, int $at, int $length): ?string
    {
        if ($length < 1) {
            return null;
        }
        if (fseek($handle, $at) !== 0) {
            return null;
        }
        $bytes = fread($handle, $length);

        return is_string($bytes) && strlen($bytes) === $length ? $bytes : null;
    }
}
