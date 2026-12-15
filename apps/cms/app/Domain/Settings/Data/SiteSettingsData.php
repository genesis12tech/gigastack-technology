<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use App\Domain\Settings\LegacySettings;
use App\Domain\Settings\SettingsDefaults;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * The site settings as the Site Settings screen edits them (FR-C15): one part per tab, named as the
 * reference's data-k keys, plus the menu, the uploaded files and the saved palettes. Publishing turns
 * it into the contract's Settings and Navigation payloads.
 */
final class SiteSettingsData extends Data
{
    /**
     * @param  list<MenuItemData>  $menu
     * @param  list<PaletteData>  $palettes
     */
    public function __construct(
        public ThemeSettingsData $theme,
        public BrandSettingsData $brand,
        public HeaderSettingsData $header,
        #[RequiredKey, V\Max(7), DataCollectionOf(MenuItemData::class)]
        public array $menu,
        public FooterSettingsData $footer,
        public HomeSettingsData $home,
        public ComponentSettingsData $comp,
        public ContactSettingsData $contact,
        public SeoSettingsData $seo,
        public IntegrationSettingsData $integr,
        public StatusSettingsData $status,
        public AdvancedSettingsData $adv,
        public SettingsFilesData $files,
        #[RequiredKey, DataCollectionOf(PaletteData::class)]
        public array $palettes,
    ) {}

    /**
     * A stored version's data, in either shape: the draft shape, or the contract Settings payload that
     * versions held before C7. Keys it lacks come from the defaults, so older versions still open.
     *
     * @param  array<string, mixed>  $data
     */
    public static function readStored(array $data): self
    {
        if (LegacySettings::isContractShape($data)) {
            $data = LegacySettings::toDraft($data, leaveOutMissing: true);
        }

        return self::from(self::merge(SettingsDefaults::draft()->toArray(), $data));
    }

    /**
     * Stored values over the defaults: objects merge key by key (an empty one keeps every default), lists are taken whole.
     *
     * @param  array<array-key, mixed>  $defaults
     * @param  array<array-key, mixed>  $stored
     * @return array<array-key, mixed>
     */
    public static function merge(array $defaults, array $stored): array
    {
        foreach ($stored as $key => $value) {
            $default = $defaults[$key] ?? null;
            $defaults[$key] = is_array($value) && is_array($default) && ! array_is_list($default) && ($value === [] || ! array_is_list($value))
                ? self::merge($default, $value)
                : $value;
        }

        return $defaults;
    }
}
