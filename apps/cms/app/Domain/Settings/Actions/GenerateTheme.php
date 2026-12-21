<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Settings\Oklch;

/**
 * The theme engine on the server (FR-C16): the 7 brand colours in, the website's token maps out
 * (light, dark, scale: the shape of packages/tokens/tokens.json). Each brand-coloured token keeps its
 * OKLCH offset from the default brand colour (packages/tokens/theme-fixture.json); every other token is
 * copied from tokens.json. resources/js/theme.ts is its twin for the live preview.
 *
 * @phpstan-type Stop array{from: string, dL: float, dC: float, dH: float}
 */
final class GenerateTheme
{
    private readonly string $tokensPath;

    public function __construct(?string $tokensPath = null)
    {
        $this->tokensPath = $tokensPath ?? (string) config('cms.tokens_path');
    }

    /**
     * @param  array<string, string>  $input  primary, accent, secondary, page, surface, text, muted
     * @return array{light: array<string, string>, dark: array<string, string>, scale: array<string, string>}
     */
    public function handle(array $input): array
    {
        $fixture = $this->read('theme-fixture.json');
        $theme = $this->read('tokens.json');
        $theme = ['light' => $theme['light'], 'dark' => $theme['dark'], 'scale' => $theme['scale']];

        foreach (['light', 'dark', 'scale'] as $part) {
            foreach ($fixture['derived'][$part] as $token => $spec) {
                $values = array_map(fn (array $stop): string => isset($stop['onColour'])
                    ? self::onColour(self::shade($input, self::stop($stop['onColour']), $fixture['achromatic']), $fixture['white'], $fixture['ink'])
                    : self::shade($input, self::stop($stop), $fixture['achromatic']), $spec['stops']);

                $theme[$part][$token] = (string) preg_replace_callback('/\{(\d+)\}/', fn (array $m): string => $values[(int) $m[1]], $spec['template']);
            }
        }

        return $theme;
    }

    /**
     * White or ink, whichever reads better on $bg (the reference's onColour()).
     */
    public static function onColour(string $bg, string $white = '#FFFFFF', string $ink = '#141421'): string
    {
        return self::ratio($white, $bg) >= self::ratio($ink, $bg) ? $white : $ink;
    }

    public static function ratio(string $a, string $b): float
    {
        $x = Oklch::luminance($a);
        $y = Oklch::luminance($b);

        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    /**
     * @param  array<string, string>  $input
     * @param  Stop  $stop
     */
    private static function shade(array $input, array $stop, float $achromaticBelow): string
    {
        $base = Oklch::fromHex($input[$stop['from']]);
        $achromatic = $base['c'] < $achromaticBelow;

        return Oklch::toHex([
            'l' => min(1.0, max(0.0, $base['l'] + $stop['dL'])),
            'c' => $achromatic ? 0.0 : max(0.0, $base['c'] + $stop['dC']),
            'h' => $achromatic ? 0.0 : Oklch::normalizeHue(($base['h'] ?? 0.0) + $stop['dH']),
        ]);
    }

    /**
     * One stop as decoded from theme-fixture.json, where whole-number offsets arrive as ints.
     *
     * @param  array<string, mixed>  $raw
     * @return Stop
     */
    private static function stop(array $raw): array
    {
        return [
            'from' => is_string($raw['from'] ?? null) ? $raw['from'] : 'primary',
            'dL' => is_numeric($raw['dL'] ?? null) ? (float) $raw['dL'] : 0.0,
            'dC' => is_numeric($raw['dC'] ?? null) ? (float) $raw['dC'] : 0.0,
            'dH' => is_numeric($raw['dH'] ?? null) ? (float) $raw['dH'] : 0.0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function read(string $file): array
    {
        static $cache = [];

        return $cache[$this->tokensPath.'/'.$file] ??= (array) json_decode((string) file_get_contents($this->tokensPath.'/'.$file), true, flags: JSON_THROW_ON_ERROR);
    }
}
