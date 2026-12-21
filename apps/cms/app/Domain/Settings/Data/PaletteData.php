<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Data;

/**
 * A palette saved with "Save current as palette": a name and the 7 brand colours.
 */
final class PaletteData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $id,
        #[RequiredKey]
        public string $name,
        #[RequiredKey]
        public string $note,
        public PaletteColoursData $c,
    ) {}
}
