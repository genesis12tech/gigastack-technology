<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * Buttons & forms (reference data-k comp.*).
 */
final class ComponentSettingsData extends Data
{
    public function __construct(
        #[V\In(['solid', 'gradient'])]
        public string $btnStyle,
        #[V\In(['default', 'large'])]
        public string $btnSize,
        #[V\In(['darken', 'lift', 'glow'])]
        public string $btnHover,
        #[V\In(['theme', 'pill'])]
        public string $btnRadius,
        #[V\In(['outline', 'filled'])]
        public string $inputStyle,
        #[V\In(['above', 'floating'])]
        public string $labelPos,
        #[RequiredKey]
        public string $success,
        #[RequiredKey]
        public string $error,
        #[RequiredKey]
        public string $required,
        public bool $whatsapp,
        public bool $backTop,
        #[V\In([480, 560, 720])]
        public int $modalWidth,
        #[V\In(['dark', 'light'])]
        public string $tooltip,
    ) {}
}
