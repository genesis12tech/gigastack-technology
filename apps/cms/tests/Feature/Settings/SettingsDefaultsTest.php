<?php

use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\LegacySettings;
use App\Domain\Settings\SettingsDefaults;

/**
 * C7 (FR-C15): defaults come from packages/tokens and the contract fixtures; the reference's own
 * defaults fill only what neither has.
 */
function tokensJson(): array
{
    return json_decode((string) file_get_contents(base_path('../../packages/tokens/tokens.json')), true, flags: JSON_THROW_ON_ERROR);
}

function referenceDefaults(): array
{
    return json_decode((string) file_get_contents(base_path('tests/Fixtures/settings/reference-defaults.json')), true, flags: JSON_THROW_ON_ERROR);
}

it('takes the colour defaults from tokens.json', function () {
    $light = tokensJson()['light'];
    $theme = SettingsDefaults::draft()->theme;

    expect([$theme->primary, $theme->accent, $theme->secondary, $theme->page, $theme->surface, $theme->text, $theme->muted])
        ->toBe([
            $light['--color-primary'], $light['--color-accent'], $light['--color-secondary'], $light['--color-surface-page'],
            $light['--color-surface-card'], $light['--color-text-primary'], $light['--color-text-secondary'],
        ]);
});

it('takes the copy defaults from the fixtures', function () {
    $settings = contractFixture('getSettings/default.json');
    $draft = SettingsDefaults::draft();

    expect($draft->brand->name)->toBe($settings['brand']['name'])
        ->and($draft->brand->tagline)->toBe($settings['brand']['tagline'])
        ->and($draft->contact->email)->toBe($settings['contact']['channels']['email'])
        ->and($draft->seo->title)->toBe($settings['seo']['defaultTitle'])
        ->and($draft->footer->desc)->toBe($settings['footer']['description'])
        ->and(count($draft->footer->cols))->toBe(count(contractFixture('getNavigation/default.json')['footer']['columns']));
});

it('agrees with the reference defaults except where the fixtures differ, each difference listed', function () {
    $fixtureWins = [
        'theme.dark', 'footer.desc', 'footer.social', 'footer.copyright', 'footer.backTop', 'footer.ctaHeading',
        'comp.whatsapp', 'comp.backTop', 'status.cookieMsg', 'integr.ga', 'footer.cols', 'menu',
    ];
    $reference = referenceDefaults();
    $draft = SettingsDefaults::draft()->toArray();
    $differences = [];

    foreach ($reference as $tab => $values) {
        if ($tab === 'menu') {
            $differences[] = 'menu';

            continue;
        }
        foreach ($values as $key => $value) {
            $ours = $draft[$tab][$key] ?? null;
            if (is_scalar($value) && (string) $value !== (is_bool($ours) ? ($ours ? '1' : '') : (string) $ours) && ! (is_bool($value) && $value === $ours)) {
                $differences[] = "{$tab}.{$key}";
            } elseif (is_array($value) && $value !== $ours) {
                $differences[] = "{$tab}.{$key}";
            }
        }
    }

    expect(array_values(array_diff($differences, $fixtureWins)))->toBe([]);
});

it('fills missing keys from defaults', function () {
    $settings = SiteSettingsData::readStored(['theme' => ['primary' => '#123456'], 'brand' => ['name' => 'Acme']]);

    expect($settings->theme->primary)->toBe('#123456')
        ->and($settings->theme->accent)->toBe(SettingsDefaults::draft()->theme->accent)
        ->and($settings->brand->name)->toBe('Acme')
        ->and($settings->contact->email)->toBe(SettingsDefaults::draft()->contact->email);
});

it('maps a contract-shaped row to the draft shape', function () {
    $settings = contractFixture('getSettings/default.json');
    $settings['brand']['colors']['primary'] = '#7400BD';
    $settings['header']['announcement']['message'] = 'Hello';

    $draft = SiteSettingsData::readStored($settings);

    expect($draft->theme->primary)->toBe('#7400BD')
        ->and($draft->header->announceText)->toBe('Hello')
        ->and(LegacySettings::isContractShape($settings))->toBeTrue()
        ->and(LegacySettings::isContractShape($draft->toArray()))->toBeFalse();
});
