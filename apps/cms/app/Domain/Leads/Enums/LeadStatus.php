<?php

namespace App\Domain\Leads\Enums;

/**
 * Status of a lead (reference/cms leads list and detail). Values are the screens' data-status.
 */
enum LeadStatus: string
{
    case New = 'new';
    case InProgress = 'progress';
    case Qualified = 'qualified';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::InProgress => 'In Progress',
            self::Qualified => 'Qualified',
            self::Closed => 'Closed',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case): array => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
