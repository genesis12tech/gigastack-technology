<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Exceptions\SettingsImportFailed;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsCodeGuard;
use App\Domain\Settings\SettingsDefaults;
use App\Domain\Settings\SettingsProblems;
use App\Domain\Settings\SettingsTab;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * "Import settings…" (FR-C15): the file is checked first (the reference's checks, then the Save draft rules)
 * and goes into the draft for review. It can't carry uploaded files or custom scripts: the draft keeps its own,
 * and someone without `manage code` also keeps the draft's CSS and overrides. Missing keys take the defaults.
 */
final class ImportSettings
{
    public const int MAX_BYTES = 1024 * 1024;

    private const array COLOURS = ['primary', 'secondary', 'accent', 'page', 'surface', 'text', 'muted'];

    public function __construct(private readonly SaveSettingsDraft $save) {}

    /**
     * @throws SettingsImportFailed
     */
    public function handle(string $json, User $by): SiteSettingsVersion
    {
        Gate::forUser($by)->authorize('import', SiteSettingsVersion::class);

        $settings = $this->read($json);
        $draft = SiteSettingsVersion::currentDraft()->settings()->toArray();

        $after = SiteSettingsData::merge(SettingsDefaults::draft()->toArray(), $settings);
        $after['files'] = $draft['files'];
        $after['integr']['head'] = $draft['integr']['head'];
        $after['integr']['body'] = $draft['integr']['body'];
        [$after] = SettingsCodeGuard::keepUnlessAllowed($by, $draft, $after);

        try {
            $after = SiteSettingsData::validateAndCreate($after)->toArray();
        } catch (ValidationException $e) {
            throw new SettingsImportFailed($this->fieldErrors($e));
        }

        return $this->save->replace($after, $by, 'imported', 'Imported settings into the draft by '.$by->name);
    }

    /**
     * The document's settings, or every reason it can't be imported.
     *
     * @return array<string, mixed>
     *
     * @throws SettingsImportFailed
     */
    private function read(string $json): array
    {
        if (strlen($json) > self::MAX_BYTES) {
            throw new SettingsImportFailed(['This file is over 1 MB. Settings files are much smaller — check you picked the right one.']);
        }

        $document = json_decode($json, true);
        if (! is_array($document)) {
            throw new SettingsImportFailed(['It isn’t valid JSON.']);
        }
        if (($document['format'] ?? null) !== ExportSettings::FORMAT || ! is_array($document['settings'] ?? null)) {
            throw new SettingsImportFailed(['It wasn’t exported from Gigastack Technology Site Settings.']);
        }
        if (is_int($document['version'] ?? null) && $document['version'] > ExportSettings::VERSION) {
            throw new SettingsImportFailed(['This file was made by a newer version of the CMS.']);
        }
        if (($document['version'] ?? null) !== ExportSettings::VERSION) {
            throw new SettingsImportFailed(['It wasn’t exported from Gigastack Technology Site Settings.']);
        }

        $settings = $document['settings'];
        foreach (ExportSettings::EXCLUDED as $key) {
            $value = Arr::get($settings, $key);
            if ($value !== null && $value !== '' && $value !== []) {
                throw new SettingsImportFailed(['Settings files can’t include uploaded files or custom scripts. Remove “'.$key.'” and try again.']);
            }
        }

        $why = [];
        foreach (array_keys(SettingsTab::NAMES) as $group) {
            if (array_key_exists($group, $settings) && ! is_array($settings[$group])) {
                $why[] = '“'.$group.'” is in the wrong format.';
            }
        }
        if (is_array($settings['theme'] ?? null)) {
            foreach (self::COLOURS as $colour) {
                $value = $settings['theme'][$colour] ?? '';
                if ($value !== '' && (! is_string($value) || ! SettingsProblems::isHex($value))) {
                    $why[] = 'Theme colour “'.$colour.'” isn’t a valid hex colour ('.(is_scalar($value) ? $value : '…').').';
                }
            }
        }
        if (array_key_exists('menu', $settings) && ! (is_array($settings['menu']) && array_is_list($settings['menu']))) {
            $why[] = 'The menu is in the wrong format.';
        }
        if ($why !== []) {
            throw new SettingsImportFailed($why);
        }
        Arr::forget($settings, ExportSettings::EXCLUDED);

        return $settings;
    }

    /**
     * "{Tab} · {Field}: {message}", one per field.
     *
     * @return list<string>
     */
    private function fieldErrors(ValidationException $e): array
    {
        $errors = [];
        foreach ($e->errors() as $key => $messages) {
            $group = explode('.', (string) $key)[0];
            $tab = $group === 'menu' ? 'header' : $group;
            $field = $group === 'menu' ? (string) $key : substr((string) $key, strlen($group) + 1);
            $errors[] = (SettingsTab::NAMES[$tab] ?? $tab).' · '.($field !== '' ? $field : $group).': '.$messages[0];
        }

        return $errors;
    }
}
