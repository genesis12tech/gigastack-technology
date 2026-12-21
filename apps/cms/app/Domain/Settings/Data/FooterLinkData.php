<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Data;

/**
 * A link in a footer column.
 */
final class FooterLinkData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $label,
        #[RequiredKey]
        public string $url,
    ) {}
}
