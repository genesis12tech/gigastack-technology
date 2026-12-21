<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * A redirect row on the SEO tab. They replace the settings redirects when the settings are published.
 */
final class RedirectRowData extends Data
{
    public function __construct(
        #[RequiredKey]
        public string $from,
        #[RequiredKey]
        public string $to,
        #[V\In(['301', '302'])]
        public string $type,
    ) {}
}
