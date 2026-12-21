<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Data;

/**
 * Advanced: custom CSS and component colour overrides (reference adv.*). Changing them needs
 * `manage code`. An empty override means "Use default".
 */
final class AdvancedSettingsData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $css,
        #[RequiredKey]
        public string $oHeader,
        #[RequiredKey]
        public string $oFooter,
        #[RequiredKey]
        public string $oLink,
        #[RequiredKey]
        public string $oCard,
    ) {}
}
