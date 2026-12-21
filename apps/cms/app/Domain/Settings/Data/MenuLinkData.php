<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * A link inside a top menu item: a dropdown link, or a mega-menu pillar. links are the pillar's own
 * sub-links, kept for the website's mega menu; the screen does not edit them.
 */
final class MenuLinkData extends Data
{
    /**
     * @param  list<LinkData>  $links
     */
    public function __construct(
        #[RequiredKey]
        public string $id,
        #[RequiredKey]
        public string $label,
        #[RequiredKey]
        public string $url,
        public bool $visible,
        public bool $newTab,
        #[RequiredKey]
        public string $desc,
        #[RequiredKey, V\Max(12), DataCollectionOf(LinkData::class)]
        public array $links,
    ) {}
}
