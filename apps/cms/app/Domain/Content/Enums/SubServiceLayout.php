<?php

namespace App\Domain\Content\Enums;

/**
 * SubService.layout (packages/contracts): the CMS "Page layout" select.
 */
enum SubServiceLayout: string
{
    case Sections = 'sections';
    case SectionsForm = 'sections-form';
    case Article = 'article';

    public function label(): string
    {
        return match ($this) {
            self::Sections => 'Full-width sections',
            self::SectionsForm => 'Full-width sections + enquiry form',
            self::Article => 'Article with “On this page” rail',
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
