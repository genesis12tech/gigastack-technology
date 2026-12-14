<?php

namespace App\Domain\Content;

/**
 * An article's read time (FR-C07): ceil(words / 200) over the text of its body blocks, at least one
 * minute. Tags are dropped and any run of whitespace separates words.
 */
final class ReadTime
{
    public const int WORDS_PER_MINUTE = 200;

    /**
     * @param  array<array-key, mixed>  $blocks  the article's body blocks ({type, text, …})
     */
    public static function minutes(array $blocks): int
    {
        return max(1, (int) ceil(self::words($blocks) / self::WORDS_PER_MINUTE));
    }

    /**
     * @param  array<array-key, mixed>  $blocks
     */
    public static function words(array $blocks): int
    {
        $count = 0;
        foreach ($blocks as $block) {
            $text = is_array($block) && is_string($block['text'] ?? null) ? $block['text'] : '';
            $words = preg_split('/\s+/u', trim(strip_tags($text)), -1, PREG_SPLIT_NO_EMPTY);
            $count += $words === false ? 0 : count($words);
        }

        return $count;
    }
}
