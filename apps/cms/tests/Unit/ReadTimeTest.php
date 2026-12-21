<?php

use App\Domain\Content\ReadTime;

/**
 * C4 gate (FR-C07): read time = ceil(words / 200), at least one minute.
 */
function paragraphOf(int $words): array
{
    return ['type' => 'paragraph', 'text' => implode(' ', array_fill(0, $words, 'word'))];
}

it('rounds words up to whole minutes at 200 words a minute', function (array $blocks, int $minutes) {
    expect(ReadTime::minutes($blocks))->toBe($minutes);
})->with([
    'no blocks' => [[], 1],
    'an empty block' => [[paragraphOf(0)], 1],
    '1 word' => [[paragraphOf(1)], 1],
    '200 words' => [[paragraphOf(200)], 1],
    '201 words' => [[paragraphOf(201)], 2],
    '400 words' => [[paragraphOf(400)], 2],
    '401 words' => [[paragraphOf(401)], 3],
]);

it('counts the words of every heading, paragraph and quote together', function () {
    $blocks = [
        ['type' => 'heading', 'level' => 2, 'text' => implode(' ', array_fill(0, 50, 'word'))],
        paragraphOf(100),
        ['type' => 'quote', 'text' => implode(' ', array_fill(0, 51, 'word')), 'attribution' => null],
    ];

    expect(ReadTime::words($blocks))->toBe(201)
        ->and(ReadTime::minutes($blocks))->toBe(2);
});

it('ignores tags and counts any run of whitespace as one gap', function () {
    $blocks = [['type' => 'paragraph', 'text' => "  <strong>Save</strong>   first,\n\tconfirm <em>second</em>.  "]];

    expect(ReadTime::words($blocks))->toBe(4);
});

it('reads non-Latin text and skips blocks without text', function () {
    $blocks = [['type' => 'paragraph', 'text' => 'नमस्ते दुनिया'], ['type' => 'paragraph'], 'not a block'];

    expect(ReadTime::words($blocks))->toBe(2);
});
