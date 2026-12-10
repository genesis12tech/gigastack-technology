<?php

namespace App\Domain\Content\Enums;

/**
 * ContentBlock.type (packages/contracts): the blocks of a case study or insight body.
 */
enum BlockType: string
{
    case Heading = 'heading';
    case Paragraph = 'paragraph';
    case Quote = 'quote';
    case Image = 'image';
    case Stat = 'stat';

    public function label(): string
    {
        return match ($this) {
            self::Heading => 'Heading',
            self::Paragraph => 'Paragraph',
            self::Quote => 'Quote',
            self::Image => 'Image',
            self::Stat => 'Stat',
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
