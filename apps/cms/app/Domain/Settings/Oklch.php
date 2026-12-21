<?php

namespace App\Domain\Settings;

/**
 * sRGB ↔ OKLab ↔ OKLCH, chroma clamping into sRGB and hex rounding, ported line for line from culori
 * 4.0.2 (src/oklab, src/lrgb, src/lch, clamp.js clampChroma, formatter.js) so the PHP theme engine gives
 * the same hex as resources/js/theme.ts.
 *
 * @phpstan-type Lch array{l: float, c: float, h: float|null}
 */
final class Oklch
{
    /**
     * @return Lch
     */
    public static function fromHex(string $hex): array
    {
        [$r, $g, $b] = self::rgb($hex);
        [$l, $a, $bb] = self::lrgbToOklab(self::toLinear($r), self::toLinear($g), self::toLinear($b));
        $c = sqrt($a * $a + $bb * $bb);

        return ['l' => $l, 'c' => $c, 'h' => $c != 0.0 ? self::normalizeHue(rad2deg(atan2($bb, $a))) : null];
    }

    /**
     * The colour as #RRGGBB after culori's clampChroma(colour, 'oklch'): kept if it is in sRGB, else its
     * chroma is bisected down until it fits; if even chroma 0 does not fit, the RGB channels are clipped.
     *
     * @param  Lch  $colour
     */
    public static function toHex(array $colour): string
    {
        return self::formatHex(self::toRgb(self::clampChroma($colour)));
    }

    public static function normalizeHue(float $hue): float
    {
        $hue = fmod($hue, 360.0);

        return $hue < 0 ? $hue + 360.0 : $hue;
    }

    /**
     * WCAG relative luminance (culori wcag.js luminance).
     */
    public static function luminance(string $hex): float
    {
        [$r, $g, $b] = array_map(self::toLinear(...), self::rgb($hex));

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    /**
     * #RGB or #RRGGBB as 0–1 channels.
     *
     * @return array{float, float, float}
     */
    public static function rgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [hexdec(substr($hex, 0, 2)) / 255, hexdec(substr($hex, 2, 2)) / 255, hexdec(substr($hex, 4, 2)) / 255];
    }

    /**
     * @param  Lch  $colour
     * @return Lch
     */
    private static function clampChroma(array $colour): array
    {
        if (self::displayable($colour)) {
            return $colour;
        }

        $clamped = [...$colour, 'c' => 0.0];
        if (! self::displayable($clamped)) {
            return $clamped;
        }

        $start = 0.0;
        $end = $colour['c'];
        $resolution = 0.4 / 2 ** 13;
        $lastGood = 0.0;

        while ($end - $start > $resolution) {
            $clamped['c'] = $start + ($end - $start) * 0.5;
            if (self::displayable($clamped)) {
                $lastGood = $clamped['c'];
                $start = $clamped['c'];
            } else {
                $end = $clamped['c'];
            }
        }

        return self::displayable($clamped) ? $clamped : [...$clamped, 'c' => $lastGood];
    }

    /**
     * @param  Lch  $colour
     */
    private static function displayable(array $colour): bool
    {
        foreach (self::toRgb($colour) as $channel) {
            if ($channel < 0 || $channel > 1) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  Lch  $colour
     * @return array{float, float, float}
     */
    private static function toRgb(array $colour): array
    {
        $h = deg2rad($colour['h'] ?? 0.0);
        $a = $colour['c'] != 0.0 ? $colour['c'] * cos($h) : 0.0;
        $b = $colour['c'] != 0.0 ? $colour['c'] * sin($h) : 0.0;
        $l = $colour['l'];

        $lms = [
            ($l + 0.3963377773761749 * $a + 0.2158037573099136 * $b) ** 3,
            ($l - 0.1055613458156586 * $a - 0.0638541728258133 * $b) ** 3,
            ($l - 0.0894841775298119 * $a - 1.2914855480194092 * $b) ** 3,
        ];

        return [
            self::toGamma(4.0767416360759574 * $lms[0] - 3.3077115392580616 * $lms[1] + 0.2309699031821044 * $lms[2]),
            self::toGamma(-1.2684379732850317 * $lms[0] + 2.6097573492876887 * $lms[1] - 0.3413193760026573 * $lms[2]),
            self::toGamma(-0.0041960761386756 * $lms[0] - 0.7034186179359362 * $lms[1] + 1.7076146940746117 * $lms[2]),
        ];
    }

    /**
     * @return array{float, float, float}
     */
    private static function lrgbToOklab(float $r, float $g, float $b): array
    {
        $l = self::cbrt(0.412221469470763 * $r + 0.5363325372617348 * $g + 0.0514459932675022 * $b);
        $m = self::cbrt(0.2119034958178252 * $r + 0.6806995506452344 * $g + 0.1073969535369406 * $b);
        $s = self::cbrt(0.0883024591900564 * $r + 0.2817188391361215 * $g + 0.6299787016738222 * $b);

        return [
            0.210454268309314 * $l + 0.7936177747023054 * $m - 0.0040720430116193 * $s,
            1.9779985324311684 * $l - 2.4285922420485799 * $m + 0.450593709617411 * $s,
            0.0259040424655478 * $l + 0.7827717124575296 * $m - 0.8086757549230774 * $s,
        ];
    }

    private static function toLinear(float $c): float
    {
        $abs = abs($c);

        return $abs <= 0.04045 ? $c / 12.92 : ($c < 0 ? -1 : 1) * (($abs + 0.055) / 1.055) ** 2.4;
    }

    private static function toGamma(float $c): float
    {
        $abs = abs($c);

        return $abs > 0.0031308 ? ($c < 0 ? -1 : 1) * (1.055 * $abs ** (1 / 2.4) - 0.055) : $c * 12.92;
    }

    private static function cbrt(float $x): float
    {
        return $x < 0 ? -((-$x) ** (1 / 3)) : $x ** (1 / 3);
    }

    /**
     * @param  array{float, float, float}  $rgb
     */
    private static function formatHex(array $rgb): string
    {
        return '#'.implode('', array_map(
            fn (float $v): string => sprintf('%02X', (int) floor(max(0.0, min(1.0, $v)) * 255 + 0.5)),
            $rgb,
        ));
    }
}
