<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * Status & privacy: maintenance, cookie consent, region and accessibility (reference data-k status.*).
 */
final class StatusSettingsData extends Data
{
    public function __construct(
        public bool $maint,
        #[RequiredKey]
        public string $maintMsg,
        #[RequiredKey]
        public string $maintUntil,
        public bool $cookie,
        #[RequiredKey]
        public string $cookieMsg,
        #[V\In(['bar', 'box'])]
        public string $cookieStyle,
        public bool $cAnalytics,
        public bool $cMarketing,
        #[V\In(['en-IN', 'en-GB', 'en-US'])]
        public string $lang,
        #[V\In(['Asia/Kolkata', 'UTC'])]
        public string $tz,
        #[V\In(['d M Y', 'd/m/Y', 'Y-m-d'])]
        public string $date,
        #[V\In(['24', '12'])]
        public string $time,
        public bool $motion,
        public bool $underline,
    ) {}
}
