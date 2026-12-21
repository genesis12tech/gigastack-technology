<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * Footer (reference data-k footer.*). ctaHighlight and ctaText have no field on the screen; they are
 * kept for the website's closing band.
 */
final class FooterSettingsData extends Data
{
    /**
     * @param  list<FooterColumnData>  $cols
     */
    public function __construct(
        #[V\In(['columns', 'simple'])]
        public string $layout,
        #[V\In(['dark', 'light', 'brand'])]
        public string $bg,
        #[RequiredKey]
        public string $desc,
        #[RequiredKey, V\Max(4), DataCollectionOf(FooterColumnData::class)]
        public array $cols,
        public bool $contactCol,
        public bool $social,
        #[RequiredKey]
        public string $copyright,
        public bool $privacy,
        public bool $terms,
        public bool $cookies,
        public bool $newsletter,
        #[RequiredKey]
        public string $newsHeading,
        public bool $ctaBand,
        #[RequiredKey]
        public string $ctaHeading,
        #[RequiredKey]
        public string $ctaHighlight,
        #[RequiredKey]
        public string $ctaText,
        #[RequiredKey]
        public string $ctaButton,
        public bool $backTop,
    ) {}
}
