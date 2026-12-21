<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * Branding & type (reference data-k brand.*). taglineHighlight has no field on the screen; it is kept
 * for the website's tagline.
 */
final class BrandSettingsData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $name,
        #[RequiredKey]
        public string $tagline,
        #[RequiredKey]
        public string $taglineHighlight,
        #[V\In(['Sora', 'Manrope', 'Inter', 'Poppins', 'DM Sans', 'Plus Jakarta Sans', 'Outfit'])]
        public string $headFont,
        #[V\In(['Sora', 'Manrope', 'Inter', 'Poppins', 'DM Sans', 'Plus Jakarta Sans', 'Outfit'])]
        public string $bodyFont,
        #[V\In([600, 700, 800])]
        public int $headWeight,
        #[V\In([15, 16, 17, 18])]
        public int $base,
        #[V\In([1.2, 1.25, 1.333])]
        public float $scale,
        public int $h1d,
        public int $h1t,
        public int $h1m,
        public int $bodyd,
        public int $bodyt,
        public int $bodym,
        #[V\In(['sharp', 'soft', 'round'])]
        public string $radius,
        #[V\In(['none', 'subtle', 'raised'])]
        public string $shadow,
        #[V\In(['compact', 'comfortable', 'spacious'])]
        public string $density,
    ) {}
}
