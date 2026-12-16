<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Media\Actions\AddMediaAsset;
use App\Domain\Settings\Data\SiteSettingsData;
use App\Domain\Settings\Exceptions\SettingsUploadRefused;
use App\Domain\Settings\Exceptions\StaleSettings;
use App\Domain\Settings\Models\SiteSettingsVersion;
use App\Domain\Settings\SettingsUploadSlot;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A Site Settings upload (FR-C15): checked against its slot, added to the media library, and put in the
 * draft's files, which is saved (and logged) like any other change. A favicon also gets favicon.ico.
 * Refused files never reach the library; neither does an upload from a screen someone else has saved since.
 */
final class StoreSettingsFile
{
    public function __construct(
        private readonly AddMediaAsset $add,
        private readonly GenerateFavicon $favicon,
        private readonly SaveSettingsDraft $save,
    ) {}

    public function handle(SettingsUploadSlot $slot, string $path, string $originalName, User $by, int $seenRevision): SiteSettingsVersion
    {
        $problem = $slot->problem($path);
        if ($problem !== null) {
            throw new SettingsUploadRefused($problem);
        }
        if (SiteSettingsVersion::currentDraft()->revision !== $seenRevision) {
            throw new StaleSettings;
        }

        return DB::transaction(function () use ($slot, $path, $originalName, $by, $seenRevision): SiteSettingsVersion {
            $asset = $this->add->handle($path, $originalName, $by, $slot->mimes());
            $data = SiteSettingsVersion::currentDraft()->settings()->toArray();

            if ($slot === SettingsUploadSlot::Video) {
                $data['files']['videoFile'] = ['url' => $asset->url()];
            } else {
                $data['files'][$slot->value] = $asset->toMedia($slot->isLogo() ? $data['brand']['name'] : '');
            }
            if ($slot === SettingsUploadSlot::Fav) {
                $data['files']['ico'] = $this->favicon->handle($asset);
            }

            return $this->save->handle(SiteSettingsData::from($data), $by, $seenRevision);
        });
    }
}
