<?php

namespace App\Domain\Settings\Data;

use Spatie\LaravelData\Data;

/**
 * The 7 brand colours of a saved palette.
 */
final class PaletteColoursData extends Data
{
    public function __construct(
        public string $primary,
        public string $secondary,
        public string $accent,
        public string $page,
        public string $surface,
        public string $text,
        public string $muted,
    ) {}
}
