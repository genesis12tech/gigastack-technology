<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Data;

/**
 * A label and address the screen keeps but does not edit: mega-menu sub-links, "All services", the
 * 404 page's buttons and link.
 */
final class LinkData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $label,
        #[RequiredKey]
        public string $href,
    ) {}
}
