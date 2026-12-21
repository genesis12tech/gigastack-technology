<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsCodeGuard;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * "Restore" on a published version (FR-C15): copies it, files included, into the draft; nothing is published.
 * Versions from before C7, or missing keys added later, are read through the defaults (readStored). Someone
 * without `manage code` keeps the draft's scripts, CSS and overrides.
 */
final class RestoreSettingsVersion
{
    public function __construct(private readonly SaveSettingsDraft $save) {}

    public function handle(SiteSettingsVersion $version, User $by): SiteSettingsVersion
    {
        Gate::forUser($by)->authorize('restore', SiteSettingsVersion::class);

        [$after] = SettingsCodeGuard::keepUnlessAllowed($by, SiteSettingsVersion::currentDraft()->settings()->toArray(), $version->settings()->toArray());

        return $this->save->replace($after, $by, 'restored', 'Restored version '.$version->version.' into the draft by '.$by->name, ['version' => $version->version]);
    }
}
