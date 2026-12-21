<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * A homepage section: shown or hidden, in order, with its background.
 */
final class HomeSectionData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $key,
        #[RequiredKey]
        public string $label,
        public bool $visible,
        #[V\In(['default', 'sunken', 'brand', 'dark'])]
        public string $bg,
    ) {}
}
