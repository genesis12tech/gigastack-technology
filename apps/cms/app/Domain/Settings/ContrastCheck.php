<?php

namespace App\Domain\Settings;

use App\Domain\Settings\Actions\GenerateTheme;
use App\Domain\Settings\Data\SiteSettingsData;

/**
 * The Theme tab's contrast check (FR-C16): the reference's contrastRows(), against WCAG 2.2 (4.5:1
 * for text, 3:1 for large text). A failing row saves as a draft but blocks publishing.
 * resources/js/theme.ts contrastRows() is its twin.
 *
 * @phpstan-type Row array{label: string, fg: string, bg: string, min: float, note: ?string, ratio: float, ok: bool}
 * @phpstan-type Options array{oHeader: string, oFooter: string, oLink: string, footerBg: string, announce: bool, announceStyle: string}
 */
final class ContrastCheck
{
    public const string WHITE = '#FFFFFF';

    public const string INK = '#141421';

    /**
     * @return list<Row>
     */
    public static function rows(SiteSettingsData $settings): array
    {
        $defaults = SettingsDefaults::draft()->theme;
        $colour = fn (string $key): string => SettingsProblems::isHex((string) $settings->theme->{$key}) ? self::hex6($settings->theme->{$key}) : $defaults->{$key};
        $override = fn (string $value): string => SettingsProblems::isHex($value) ? self::hex6($value) : '';

        return self::rowsFor(
            ['primary' => $colour('primary'), 'accent' => $colour('accent'), 'secondary' => $colour('secondary'), 'page' => $colour('page'), 'surface' => $colour('surface'), 'text' => $colour('text'), 'muted' => $colour('muted')],
            [
                'oHeader' => $override($settings->adv->oHeader),
                'oFooter' => $override($settings->adv->oFooter),
                'oLink' => $override($settings->adv->oLink),
                'footerBg' => $settings->footer->bg,
                'announce' => $settings->header->announce,
                'announceStyle' => $settings->header->announceStyle,
            ],
        );
    }

    /**
     * The failing rows as publish problems, in the reference's words.
     *
     * @return list<array{tab: string, field: ?string, message: string}>
     */
    public static function failures(SiteSettingsData $settings): array
    {
        $problems = [];
        foreach (self::rows($settings) as $row) {
            if (! $row['ok']) {
                $problems[] = [
                    'tab' => str_starts_with($row['label'], 'Footer') && SettingsProblems::isHex($settings->adv->oFooter) ? 'adv' : 'theme',
                    'field' => null,
                    'message' => $row['label'].' fails contrast ('.number_format($row['ratio'], 1).' : 1, needs '.$row['min'].')',
                ];
            }
        }

        return $problems;
    }

    /**
     * @param  array<string, string>  $c  the 7 brand colours, #RRGGBB
     * @param  Options  $o
     * @return list<Row>
     */
    public static function rowsFor(array $c, array $o): array
    {
        $on = GenerateTheme::onColour($c['primary']);
        $rows = [
            ['label' => 'Body text on the page', 'fg' => $c['text'], 'bg' => $c['page'], 'min' => 4.5, 'note' => null],
            ['label' => 'Secondary text on cards', 'fg' => $c['muted'], 'bg' => $c['surface'], 'min' => 4.5, 'note' => null],
            ['label' => 'Button label on Primary', 'fg' => $on, 'bg' => $c['primary'], 'min' => 4.5, 'note' => $on === self::WHITE ? 'White label chosen automatically' : 'Dark label chosen automatically'],
            ['label' => 'Links on cards', 'fg' => $o['oLink'] !== '' ? $o['oLink'] : $c['primary'], 'bg' => $c['surface'], 'min' => 4.5, 'note' => null],
            ['label' => 'Accent words in large headings', 'fg' => $c['accent'], 'bg' => $c['page'], 'min' => 3.0, 'note' => null],
        ];
        if ($o['oHeader'] !== '') {
            $rows[] = ['label' => 'Menu text on header override', 'fg' => $c['text'], 'bg' => $o['oHeader'], 'min' => 4.5, 'note' => null];
        }
        $footer = self::footerBackground($c, $o);
        $rows[] = ['label' => 'Footer text', 'fg' => GenerateTheme::onColour($footer), 'bg' => $footer, 'min' => 4.5, 'note' => null];
        if ($o['announce'] && $o['announceStyle'] === 'brand') {
            $rows[] = ['label' => 'Announcement bar text', 'fg' => self::WHITE, 'bg' => $c['primary'], 'min' => 4.5, 'note' => null];
        }

        $checked = [];
        foreach ($rows as $row) {
            $ratio = self::ratio($row['fg'], $row['bg']);
            $checked[] = [...$row, 'ratio' => round($ratio, 2), 'ok' => $ratio >= $row['min']];
        }

        return $checked;
    }

    public static function ratio(string $a, string $b): float
    {
        return GenerateTheme::ratio($a, $b);
    }

    /**
     * The footer's background: the Advanced override, else the Footer tab's choice (reference footerBg()).
     *
     * @param  array<string, string>  $c
     * @param  array{oFooter: string, footerBg: string}  $o
     */
    public static function footerBackground(array $c, array $o): string
    {
        return $o['oFooter'] !== '' ? $o['oFooter'] : match ($o['footerBg']) {
            'light' => self::mix($c['page'], '#000000', 0.03),
            'brand' => $c['primary'],
            default => self::INK,
        };
    }

    /**
     * The reference's mix(): a straight blend in 8-bit RGB.
     */
    public static function mix(string $a, string $b, float $t): string
    {
        $x = array_map(fn (float $v): float => $v * 255, Oklch::rgb($a));
        $y = array_map(fn (float $v): float => $v * 255, Oklch::rgb($b));

        return '#'.implode('', array_map(fn (int $i): string => sprintf('%02X', (int) floor(max(0, min(255, $x[$i] + ($y[$i] - $x[$i]) * $t)) + 0.5)), [0, 1, 2]));
    }

    private static function hex6(string $value): string
    {
        $value = ltrim(trim($value), '#');

        return '#'.strtoupper(strlen($value) === 3 ? $value[0].$value[0].$value[1].$value[1].$value[2].$value[2] : $value);
    }
}
