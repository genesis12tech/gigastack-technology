<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * A top item of the main menu (at most 7; at most 12 links each). display is link or mega.
 */
final class MenuItemData extends Data
{
    /**
     * @param  list<MenuLinkData>  $children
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
        #[V\In(['link', 'mega'])]
        public string $display,
        #[RequiredKey, V\Max(12), DataCollectionOf(MenuLinkData::class)]
        public array $children,
    ) {}
}
