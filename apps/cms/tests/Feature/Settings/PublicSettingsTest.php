<?php

use App\Domain\Content\Models\LegalPage;
use App\Domain\Settings\Actions\BuildPublicSettings;
use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\LegacySettings;
use App\Domain\Settings\SettingsDefaults;
use Illuminate\Validation\ValidationException;

/*
| C7 (FR-C15): publishing turns the draft into the contract's Settings and Navigation payloads, checked
| by the contract-generated Data classes. LegacySettings is the way back.
*/

/**
 * Objects sorted by key at every level, so payloads compare by content.
 */
function canonical(mixed $value): mixed
{
    if (! is_array($value)) {
        return $value;
    }
    $value = array_map(canonical(...), $value);
    if (! array_is_list($value)) {
        ksort($value);
    }

    return $value;
}

function publishLegalPages(): void
{
    foreach (['privacy-policy' => 'Privacy Policy', 'terms' => 'Terms & Conditions'] as $slug => $title) {
        LegalPage::factory()->published()->create(['slug' => $slug, 'title' => $title]);
    }
}

it('builds the getSettings and getNavigation fixtures from the defaults', function () {
    publishLegalPages();
    $public = app(BuildPublicSettings::class)->handle(SettingsDefaults::draft());
    $settings = contractFixture('getSettings/default.json');

    $tokens = $public['settings']['theme']['tokens'];
    unset($public['settings']['theme']['tokens'], $settings['theme']['tokens']);

    expect(canonical($public['settings']))->toBe(canonical($settings))
        ->and(canonical($public['navigation']))->toBe(canonical(contractFixture('getNavigation/default.json')))
        ->and(array_keys($tokens))->toBe(['light', 'dark', 'scale'])
        ->and($tokens['light']['--color-primary'])->toBe('#9601EF')
        ->and($tokens['dark']['--color-primary'])->toBe('#C9A2FF');
});

it('stores every enabled legal link, whether or not its page is published yet', function () {
    LegalPage::factory()->published()->create(['slug' => 'terms', 'title' => 'Terms & Conditions']);
    LegalPage::factory()->create(['slug' => 'privacy-policy', 'title' => 'Privacy Policy']);

    $legal = app(BuildPublicSettings::class)->handle(SettingsDefaults::draft())['navigation']['legal'];

    // The published-only view is decided when the API serves it (SiteEndpointsTest).
    expect($legal)->toBe([['label' => 'Privacy Policy', 'href' => '/privacy-policy'], ['label' => 'Terms & Conditions', 'href' => '/terms']]);
});

it('leaves a legal page out when its footer switch is off', function () {
    publishLegalPages();
    $data = SettingsDefaults::draft()->toArray();
    $data['footer']['privacy'] = false;

    $legal = app(BuildPublicSettings::class)->handle(SiteSettingsData::from($data))['navigation']['legal'];

    expect(array_column($legal, 'href'))->toBe(['/terms']);
});

it('leaves hidden menu items and links out and builds the mega menu from the mega item', function () {
    $data = SettingsDefaults::draft()->toArray();
    $data['menu'][1]['visible'] = false;
    $data['menu'][0]['children'][0]['visible'] = false;
    $data['menu'][2]['children'] = [['id' => 'm31', 'label' => 'Guides', 'url' => '/insights/guides', 'visible' => true, 'newTab' => false, 'desc' => '', 'links' => []]];

    $nav = app(BuildPublicSettings::class)->handle(SiteSettingsData::from($data))['navigation'];

    expect(array_column($nav['header']['items'], 'label'))->toBe(['Services', 'Insights', 'About Us', 'Contact Us'])
        ->and($nav['header']['items'][0]['children'])->toBe([])
        ->and($nav['header']['items'][1]['children'])->toBe([['label' => 'Guides', 'href' => '/insights/guides']])
        ->and(array_column($nav['megaMenu']['pillars'], 'label'))->toBe(['Web Development', 'Digital Marketing', 'Branding', 'Mobile App Development']);
});

it('refuses a payload the contract does not allow, naming the field', function () {
    $data = SettingsDefaults::draft()->toArray();
    $data['brand']['h1d'] = 100;

    try {
        app(BuildPublicSettings::class)->handle(SiteSettingsData::from($data));
        $this->fail('Expected a validation error');
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toContain('theme.sizes.h1.desktop');
    }
});

it('round-trips a changed contract payload through the draft', function () {
    publishLegalPages();
    $settings = contractFixture('getSettings/default.json');
    $settings['header']['announcement'] = ['enabled' => true, 'message' => 'Hello', 'href' => '/contact', 'style' => 'brand', 'startsOn' => '2027-01-01', 'endsOn' => '2027-01-31', 'dismissible' => false];
    $settings['contact']['social']['x'] = 'https://x.com/gigastack';
    $settings['theme']['customCss'] = '.hero { color: red; }';
    $settings['theme']['overrides']['linkText'] = '#1A56DB';
    $settings['integrations']['analytics']['ga4'] = 'G-7QX2LM4K9P';
    $settings['layout']['sectionSpacing'] = 'large';
    $navigation = contractFixture('getNavigation/default.json');

    $draft = SiteSettingsData::from(SiteSettingsData::merge(SettingsDefaults::draft()->toArray(), LegacySettings::toDraft($settings, $navigation)));
    $public = app(BuildPublicSettings::class)->handle($draft);
    unset($public['settings']['theme']['tokens'], $settings['theme']['tokens']);

    expect(canonical($public['settings']))->toBe(canonical($settings))
        ->and(canonical($public['navigation']))->toBe(canonical($navigation));
});
