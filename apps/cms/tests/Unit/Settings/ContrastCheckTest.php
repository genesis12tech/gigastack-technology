<?php

use App\Domain\Settings\ContrastCheck;

/*
| C7 (FR-C16): the contrast rows are the reference's contrastRows(), the same as resources/js/theme.ts,
| and their ratios are WCAG 2.2's.
*/

function contrastFixture(): array
{
    return json_decode((string) file_get_contents(dirname(__DIR__, 5).'/packages/tokens/theme-fixture.json'), true, flags: JSON_THROW_ON_ERROR);
}

$plain = ['oHeader' => '', 'oFooter' => '', 'oLink' => '', 'footerBg' => 'dark', 'announce' => false, 'announceStyle' => 'gradient'];

it('gives the fixture rows for every brand set', function (array $case) {
    $rows = ContrastCheck::rowsFor($case['input'], $case['contrast']);

    expect(count($rows))->toBe(count($case['expected']['rows']));
    foreach ($case['expected']['rows'] as $i => $want) {
        expect([$rows[$i]['label'], $rows[$i]['fg'], $rows[$i]['bg'], $rows[$i]['min'], $rows[$i]['note'], $rows[$i]['ok']])
            ->toEqual([$want['label'], $want['fg'], $want['bg'], $want['min'], $want['note'], $want['ok']])
            ->and(abs($rows[$i]['ratio'] - $want['ratio']))->toBeLessThan(0.005);
    }
})->with(fn () => array_map(fn (array $case) => [$case], array_column(contrastFixture()['cases'], null, 'name')));

it('measures #FFFFFF on #FFFFFF as 1.00 and #000000 on #FFFFFF as 21.00', function () {
    expect(round(ContrastCheck::ratio('#FFFFFF', '#FFFFFF'), 2))->toBe(1.0)
        ->and(round(ContrastCheck::ratio('#000000', '#FFFFFF'), 2))->toBe(21.0)
        ->and(round(ContrastCheck::ratio('#FFF', '#000'), 2))->toBe(21.0);
});

it('picks the reference onColour for the button label', function () use ($plain) {
    $rows = ContrastCheck::rowsFor([...contrastFixture()['defaults'], 'primary' => '#E0D4FF'], $plain);

    expect($rows[2]['fg'])->toBe('#141421')->and($rows[2]['note'])->toBe('Dark label chosen automatically');
});

it('adds the header row only with an override and the announcement row only for the brand style', function () use ($plain) {
    $labels = fn (array $o) => array_column(ContrastCheck::rowsFor(contrastFixture()['defaults'], [...$plain, ...$o]), 'label');

    expect($labels([]))->not->toContain('Menu text on header override')->not->toContain('Announcement bar text')
        ->and($labels(['oHeader' => '#FFFFFF']))->toContain('Menu text on header override')
        ->and($labels(['announce' => true, 'announceStyle' => 'gradient']))->not->toContain('Announcement bar text')
        ->and($labels(['announce' => true, 'announceStyle' => 'brand']))->toContain('Announcement bar text');
});

it('fails secondary text in #9A9CA5 on white', function () use ($plain) {
    $row = ContrastCheck::rowsFor([...contrastFixture()['defaults'], 'muted' => '#9A9CA5'], $plain)[1];

    expect($row['label'])->toBe('Secondary text on cards')->and($row['ok'])->toBeFalse();
});
