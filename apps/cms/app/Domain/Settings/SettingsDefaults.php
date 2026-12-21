<?php

namespace App\Domain\Settings;

use App\Domain\Settings\Data\SiteSettingsData;
use RuntimeException;

/**
 * The default site settings (FR-C15): colours from packages/tokens, everything else from the
 * getSettings, getNavigation and listRedirects fixtures, read into the draft shape.
 */
final class SettingsDefaults
{
    /**
     * The reference's built-in palettes (Site Settings › Theme › Palette).
     *
     * @var list<array{id: string, name: string, note: string, c: array{primary: string, secondary: string, accent: string, page: string, surface: string, text: string, muted: string}}>
     */
    public const array PALETTES = [
        ['id' => 'spectrum', 'name' => 'Signature Spectrum', 'note' => 'Brand default', 'c' => ['primary' => '#9601EF', 'secondary' => '#05C6FB', 'accent' => '#FB049B', 'page' => '#F5F7FB', 'surface' => '#FFFFFF', 'text' => '#141421', 'muted' => '#60636F']],
        ['id' => 'contrast', 'name' => 'High contrast', 'note' => 'Darker text and links', 'c' => ['primary' => '#7400BD', 'secondary' => '#05C6FB', 'accent' => '#C4007A', 'page' => '#FFFFFF', 'surface' => '#FFFFFF', 'text' => '#0B0B14', 'muted' => '#474A55']],
    ];

    private static ?SiteSettingsData $draft = null;

    public static function draft(): SiteSettingsData
    {
        return self::$draft ??= self::build();
    }

    /**
     * The defaults for one tab's part of the draft.
     *
     * @return array<string, mixed>
     */
    public static function tab(SettingsTab $tab): array
    {
        $defaults = self::draft()->toArray();
        $owned = $tab->owns();

        return [
            ...array_intersect_key($defaults, array_flip($owned['keys'])),
            'files' => array_intersect_key($defaults['files'], array_flip($owned['files'])),
        ];
    }

    /**
     * The built-in palette these colours match, or custom.
     *
     * @param  array<string, string>  $colors  contract brand.colors
     */
    public static function paletteId(array $colors): string
    {
        $theme = ['primary' => $colors['primary'] ?? '', 'secondary' => $colors['secondary'] ?? '', 'accent' => $colors['accent'] ?? '', 'page' => $colors['pageBackground'] ?? '', 'surface' => $colors['surface'] ?? '', 'text' => $colors['text'] ?? '', 'muted' => $colors['mutedText'] ?? ''];

        foreach (self::PALETTES as $palette) {
            if (array_map('strtoupper', $theme) === $palette['c']) {
                return $palette['id'];
            }
        }

        return 'custom';
    }

    private static function build(): SiteSettingsData
    {
        $light = self::read(config('cms.tokens_path').'/tokens.json')['light'];
        $draft = LegacySettings::toDraft(self::fixture('getSettings/default.json'), self::fixture('getNavigation/default.json'));

        $draft['theme'] = [...$draft['theme'],
            'primary' => $light['--color-primary'],
            'accent' => $light['--color-accent'],
            'secondary' => $light['--color-secondary'],
            'page' => $light['--color-surface-page'],
            'surface' => $light['--color-surface-card'],
            'text' => $light['--color-text-primary'],
            'muted' => $light['--color-text-secondary'],
        ];
        $draft['files']['ico'] = null;
        $draft['files']['videoFile'] = null;
        $draft['seo']['redirects'] = array_map(
            fn (array $redirect): array => ['from' => $redirect['from'], 'to' => $redirect['to'], 'type' => (string) $redirect['type']],
            self::fixture('listRedirects/default.json'),
        );
        $draft['palettes'] = [];

        return SiteSettingsData::from($draft);
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function fixture(string $path): array
    {
        return self::read(rtrim((string) config('cms.fixtures_path'), '/\\').'/'.$path);
    }

    /**
     * @return array<array-key, mixed>
     */
    private static function read(string $file): array
    {
        if (! is_file($file)) {
            throw new RuntimeException("Settings defaults not found: {$file}.");
        }

        return (array) json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
    }
}
