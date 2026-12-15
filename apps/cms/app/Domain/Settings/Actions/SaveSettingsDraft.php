<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Exceptions\StaleSettings;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsChanges;
use App\Domain\Settings\SettingsCodeGuard;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Saves the whole settings draft (FR-C15). A draft with problems still saves; they block publishing.
 * The save is refused when someone else saved since this person loaded the draft (revision).
 * Changing scripts, CSS or the component overrides needs `manage code` (SettingsCodeGuard).
 */
final class SaveSettingsDraft
{
    public function handle(SiteSettingsData $data, User $by, int $seenRevision): SiteSettingsVersion
    {
        return DB::transaction(function () use ($data, $by, $seenRevision): SiteSettingsVersion {
            $draft = SiteSettingsVersion::query()->lockForUpdate()->findOrFail(SiteSettingsVersion::currentDraft()->id);
            if ($draft->revision !== $seenRevision) {
                throw new StaleSettings;
            }

            SettingsCodeGuard::assertMayChange($by, $draft->settings()->toArray(), $data->toArray());
            $changes = SettingsChanges::between($draft->settings()->toArray(), $data->toArray());
            $draft->update(['data' => $data->toArray(), 'revision' => $draft->revision + 1]);
            app(SyncSettingsMediaUsages::class)->handle($draft);

            if ($changes !== []) {
                activity('settings')->performedOn($draft)->causedBy($by)->event('saved')
                    ->withProperties(['changes' => $changes])
                    ->log('Draft saved by '.$by->name.' · '.count($changes).' '.(count($changes) === 1 ? 'change' : 'changes'));
            }

            return $draft;
        });
    }

    /**
     * Replaces the whole draft for restore and import (no revision check: what the browser had is replaced),
     * logged with its own event and message. $after has passed SettingsCodeGuard::keepUnlessAllowed().
     *
     * @param  array<string, mixed>  $after
     * @param  array<string, mixed>  $properties
     */
    public function replace(array $after, User $by, string $event, string $message, array $properties = []): SiteSettingsVersion
    {
        return DB::transaction(function () use ($after, $by, $event, $message, $properties): SiteSettingsVersion {
            $draft = SiteSettingsVersion::query()->lockForUpdate()->findOrFail(SiteSettingsVersion::currentDraft()->id);
            $before = $draft->settings()->toArray();
            $after = SiteSettingsData::from($after)->toArray();
            SettingsCodeGuard::assertMayChange($by, $before, $after);

            $draft->update(['data' => $after, 'revision' => $draft->revision + 1]);
            app(SyncSettingsMediaUsages::class)->handle($draft);
            activity('settings')->performedOn($draft)->causedBy($by)->event($event)
                ->withProperties([...$properties, 'changes' => SettingsChanges::between($before, $after)])
                ->log($message);

            return $draft;
        });
    }
}
