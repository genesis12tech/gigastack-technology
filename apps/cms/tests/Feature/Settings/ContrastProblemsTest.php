<?php

use App\Domain\Settings\ContrastCheck;
use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\SettingsDefaults;

/*
| C7 (FR-C16): the draft's contrast rows, and failing rows as publish problems in the reference's words.
*/

function settingsWith(callable $change): SiteSettingsData
{
    $data = SettingsDefaults::draft()->toArray();
    $change($data);

    return SiteSettingsData::from($data);
}

it('passes every row with the default brand', function () {
    expect(ContrastCheck::failures(SettingsDefaults::draft()))->toBe([])
        ->and(array_column(ContrastCheck::rows(SettingsDefaults::draft()), 'label'))->toBe([
            'Body text on the page', 'Secondary text on cards', 'Button label on Primary', 'Links on cards',
            'Accent words in large headings', 'Footer text',
        ]);
});

it('reports a failing row on the Theme tab with its ratio', function () {
    $problems = ContrastCheck::failures(settingsWith(fn (array &$d) => $d['theme']['muted'] = '#9A9CA5'));

    expect($problems)->toBe([['tab' => 'theme', 'field' => null, 'message' => 'Secondary text on cards fails contrast (2.7 : 1, needs 4.5)']]);
});

it('reports a failing footer override on the Advanced tab', function () {
    $problems = ContrastCheck::failures(settingsWith(fn (array &$d) => $d['adv']['oFooter'] = '#777777'));

    expect($problems)->toBe([['tab' => 'adv', 'field' => null, 'message' => 'Footer text fails contrast (4.5 : 1, needs 4.5)']]);
});

it('uses the default colour while a field holds a half-typed hex', function () {
    $rows = ContrastCheck::rows(settingsWith(fn (array &$d) => $d['theme']['text'] = '#14'));

    expect($rows[0]['fg'])->toBe('#141421');
});

it('reads a short hex as its long form', function () {
    $rows = ContrastCheck::rows(settingsWith(fn (array &$d) => $d['theme']['text'] = '#000'));

    expect($rows[0]['fg'])->toBe('#000000');
});
