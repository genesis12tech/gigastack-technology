<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * Header & menu (reference data-k header.*). The menu itself is SiteSettingsData::$menu. megaNote and
 * megaAll have no field on the screen; they are kept for the website's mega menu.
 */
final class HeaderSettingsData extends Data
{
    public function __construct(
        #[V\In(['left', 'center', 'minimal'])]
        public string $layout,
        #[V\In([64, 72, 88])]
        public int $height,
        public bool $sticky,
        public bool $transparent,
        #[RequiredKey]
        public string $ctaLabel,
        #[RequiredKey]
        public string $ctaLink,
        #[V\In(['solid', 'gradient', 'outline'])]
        public string $ctaStyle,
        #[V\In(['drawer', 'full'])]
        public string $mobile,
        public bool $mobileContact,
        public bool $announce,
        #[RequiredKey]
        public string $announceText,
        #[RequiredKey]
        public string $announceLink,
        #[V\In(['gradient', 'brand', 'dark'])]
        public string $announceStyle,
        #[RequiredKey]
        public string $announceStart,
        #[RequiredKey]
        public string $announceEnd,
        public bool $announceDismiss,
        #[RequiredKey]
        public string $megaNote,
        public LinkData $megaAll,
    ) {}
}
