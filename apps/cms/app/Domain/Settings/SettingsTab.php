<?php

namespace App\Domain\Settings;

/**
 * The 12 Site Settings tabs in reference order (FR-C15), with the label, the part of SiteSettingsData
 * each resets, and whether it needs `manage code`.
 */
enum SettingsTab: string
{
    case Theme = 'theme';
    case Brand = 'brand';
    case Header = 'header';
    case Footer = 'footer';
    case Home = 'home';
    case Comp = 'comp';
    case Contact = 'contact';
    case Seo = 'seo';
    case Integr = 'integr';
    case Status = 'status';
    case Adv = 'adv';
    case History = 'history';

    /** The reference's NAME map: what the toasts, the publish summary, the problem list and import errors call each tab. */
    public const array NAMES = [
        'theme' => 'Theme & colours', 'brand' => 'Branding & typography', 'header' => 'Header & navigation', 'footer' => 'Footer',
        'home' => 'Homepage & layout', 'comp' => 'Buttons, forms & components', 'contact' => 'Contact & social', 'seo' => 'SEO & metadata',
        'integr' => 'Integrations', 'status' => 'Site status, privacy & region', 'adv' => 'Advanced',
    ];

    public function label(): string
    {
        return match ($this) {
            self::Theme => 'Theme & colours',
            self::Brand => 'Branding & type',
            self::Header => 'Header & menu',
            self::Footer => 'Footer',
            self::Home => 'Homepage & layout',
            self::Comp => 'Buttons & forms',
            self::Contact => 'Contact & social',
            self::Seo => 'SEO & metadata',
            self::Integr => 'Integrations',
            self::Status => 'Status & privacy',
            self::Adv => 'Advanced',
            self::History => 'History & backups',
        };
    }

    public function needsCode(): bool
    {
        return $this === self::Integr || $this === self::Adv;
    }

    /**
     * The SiteSettingsData keys this tab owns, uploaded files included (reference FILETAB).
     *
     * @return array{keys: list<string>, files: list<string>}
     */
    public function owns(): array
    {
        return match ($this) {
            self::Theme => ['keys' => ['theme'], 'files' => []],
            self::Brand => ['keys' => ['brand'], 'files' => ['logo', 'logoAlt', 'logoFoot', 'fav', 'ico', 'touch']],
            self::Header => ['keys' => ['header', 'menu'], 'files' => []],
            self::Home => ['keys' => ['home'], 'files' => ['hero', 'videoFile']],
            self::Seo => ['keys' => ['seo'], 'files' => ['og']],
            self::History => ['keys' => [], 'files' => []],
            default => ['keys' => [$this->value], 'files' => []],
        };
    }
}
