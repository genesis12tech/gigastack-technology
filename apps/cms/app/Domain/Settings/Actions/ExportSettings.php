<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * "Download settings (.json)" (FR-C15): the draft as the reference exports it, without uploaded files or custom
 * scripts. Logged.
 */
final class ExportSettings
{
    public const string FORMAT = 'gigastack-technology-site-settings';

    public const int VERSION = 1;

    /** Never exported, and refused on import. */
    public const array EXCLUDED = ['files', 'integr.head', 'integr.body'];

    /**
     * @return array{format: string, version: int, exportedAt: string, exportedBy: string, settings: array<string, mixed>}
     */
    public function handle(SiteSettingsData $settings, User $by): array
    {
        Gate::forUser($by)->authorize('export', SiteSettingsVersion::class);

        $data = $settings->toArray();
        Arr::forget($data, self::EXCLUDED);
        activity('settings')->causedBy($by)->event('exported')->log('Settings exported by '.$by->name);

        return ['format' => self::FORMAT, 'version' => self::VERSION, 'exportedAt' => now()->toIso8601String(), 'exportedBy' => $by->name, 'settings' => $data];
    }
}
