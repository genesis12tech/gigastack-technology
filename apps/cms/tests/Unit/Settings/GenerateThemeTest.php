<?php

use App\Domain\Settings\Actions\GenerateTheme;

/*
| C7 (FR-C16): the PHP theme engine gives the shared fixture's tokens for every brand set, the same as
| resources/js/theme.ts (tested against the same file by node --test).
*/

function tokensPath(): string
{
    return dirname(__DIR__, 5).'/packages/tokens';
}

function themeFixture(): array
{
    return json_decode((string) file_get_contents(tokensPath().'/theme-fixture.json'), true, flags: JSON_THROW_ON_ERROR);
}

it('gives every derived token of the fixture', function (array $case) {
    $theme = (new GenerateTheme(tokensPath()))->handle($case['input']);

    foreach (['light', 'dark', 'scale'] as $part) {
        foreach ($case['expected'][$part] as $token => $value) {
            expect($theme[$part][$token])->toBe($value, "{$case['name']}: {$part} {$token}");
        }
    }
})->with(fn () => array_map(fn (array $case) => [$case], array_column(themeFixture()['cases'], null, 'name')));

it('copies the tokens no brand colour drives from tokens.json', function () {
    $tokens = json_decode((string) file_get_contents(tokensPath().'/tokens.json'), true);
    $theme = (new GenerateTheme(tokensPath()))->handle(themeFixture()['defaults']);

    expect($theme['light']['--color-error-text'])->toBe($tokens['light']['--color-error-text'])
        ->and($theme['dark']['--color-surface-page'])->toBe($tokens['dark']['--color-surface-page'])
        ->and($theme['scale']['--radius-md'])->toBe($tokens['scale']['--radius-md'])
        ->and(array_keys($theme['light']))->toBe(array_keys($tokens['light']));
});

it('brings out-of-gamut shades into sRGB', function () {
    $theme = (new GenerateTheme(tokensPath()))->handle([...themeFixture()['defaults'], 'primary' => '#00FF66']);

    foreach (['--color-primary-subtle', '--color-primary-strong', '--color-primary-border'] as $token) {
        expect($theme['light'][$token])->toMatch('/^#[0-9A-F]{6}$/');
    }
});
