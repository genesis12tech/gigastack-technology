<?php

namespace App\Domain\Content\Enums;

/**
 * InsightTopic (packages/contracts): the website's Insights filter chips and the CMS "Topic" select.
 */
enum InsightTopic: string
{
    case WebDesign = 'web-design';
    case Development = 'development';
    case Marketing = 'marketing';

    public function label(): string
    {
        return match ($this) {
            self::WebDesign => 'Web design',
            self::Development => 'Development',
            self::Marketing => 'Marketing',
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
