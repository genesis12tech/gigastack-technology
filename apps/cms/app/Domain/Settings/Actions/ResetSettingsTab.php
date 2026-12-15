<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsChanges;
use App\Domain\Settings\SettingsCodeGuard;
use App\Domain\Settings\SettingsDefaults;
use App\Domain\Settings\SettingsTab;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * "Reset to default" for one tab (FR-C15): its part of the draft, its files included, goes back to
 * the defaults; the other tabs are left as they are.
 */
final class ResetSettingsTab
{
    public function handle(SettingsTab $tab, User $by): SiteSettingsVersion
    {
        return DB::transaction(function () use ($tab, $by): SiteSettingsVersion {
            $draft = SiteSettingsVersion::query()->lockForUpdate()->findOrFail(SiteSettingsVersion::currentDraft()->id);
            $before = $draft->settings()->toArray();
            $defaults = SettingsDefaults::tab($tab);

            $after = [...$before, ...array_diff_key($defaults, ['files' => true])];
            $after['files'] = [...$before['files'], ...$defaults['files']];
            $after = SiteSettingsData::from($after)->toArray();
            SettingsCodeGuard::assertMayChange($by, $before, $after);

            $draft->update(['data' => $after, 'revision' => $draft->revision + 1]);
            app(SyncSettingsMediaUsages::class)->handle($draft);
            activity('settings')->performedOn($draft)->causedBy($by)->event('reset')
                ->withProperties(['tab' => $tab->value, 'changes' => SettingsChanges::between($before, $after)])
                ->log('Tab “'.$tab->label().'” reset to defaults by '.$by->name);

            return $draft;
        });
    }
}
