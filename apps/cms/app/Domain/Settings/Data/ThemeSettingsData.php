<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * Theme & colours (reference data-k theme.*). Colours are checked as hex when publishing, so a draft
 * can hold a half-typed value.
 */
final class ThemeSettingsData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $palette,
        #[RequiredKey]
        public string $primary,
        #[RequiredKey]
        public string $accent,
        #[RequiredKey]
        public string $secondary,
        #[RequiredKey]
        public string $page,
        #[RequiredKey]
        public string $surface,
        #[RequiredKey]
        public string $text,
        #[RequiredKey]
        public string $muted,
        #[V\In(['device', 'toggle', 'light'])]
        public string $dark,
    ) {}
}
