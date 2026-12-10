<?php

namespace App\Domain\Content\Enums;

/**
 * SubServiceSectionOffer.linkedOffer (packages/contracts): the CMS "Linked offer" select on Digital
 * Marketing pages. The values are the contract's, capitalised; no linked offer is null, not a case.
 */
enum OfferTier: string
{
    case Launch = 'Launch';
    case Optimize = 'Optimize';
    case Grow = 'Grow';
    case Evolve = 'Evolve';

    public function label(): string
    {
        return $this->value;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
