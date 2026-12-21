<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * A footer link column (at most 4; at most 8 links each, as the screen's Add link allows).
 */
final class FooterColumnData extends Data
{
    /**
     * @param  list<FooterLinkData>  $links
     */
    public function __construct(
        #[RequiredKey]
        public string $id,
        #[RequiredKey]
        public string $heading,
        #[RequiredKey, V\Max(8), DataCollectionOf(FooterLinkData::class)]
        public array $links,
    ) {}
}
