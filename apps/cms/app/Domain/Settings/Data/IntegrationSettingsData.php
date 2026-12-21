<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Data;

/**
 * Integrations (reference data-k integr.*). head and body are custom scripts: changing them needs
 * `manage code`.
 */
final class IntegrationSettingsData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $ga,
        #[RequiredKey]
        public string $gtm,
        #[RequiredKey]
        public string $pixel,
        public bool $consentGate,
        #[RequiredKey]
        public string $gsc,
        #[RequiredKey]
        public string $bing,
        #[RequiredKey]
        public string $head,
        #[RequiredKey]
        public string $body,
    ) {}
}
