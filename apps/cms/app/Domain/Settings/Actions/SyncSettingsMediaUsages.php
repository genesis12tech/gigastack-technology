<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Media\Models\MediaAsset;
use App\Domain\Media\Models\MediaUsage;
use App\Domain\Publishing\MediaReferences;
use App\Domain\Settings\Models\SiteSettingsVersion;

/**
 * Rebuilds a settings version's media_usages rows from its files (FR-C08), the way SyncMediaUsages does for
 * pages: one row per library file and field (files.logo, files.videoFile…). The state is the version's
 * status, so the live settings' files count as published and can't be removed from the library.
 */
final class SyncSettingsMediaUsages
{
    public function handle(SiteSettingsVersion $version): void
    {
        $files = $version->settings()->toArray()['files'];
        $urls = [];
        foreach (MediaReferences::find($files, 'files.') as $field => $media) {
            $urls[$field] = (string) $media['url'];
        }
        if (is_array($files['videoFile'] ?? null) && is_string($files['videoFile']['url'] ?? null)) {
            $urls['files.videoFile'] = $files['videoFile']['url'];
        }

        $state = $version->status->value;
        MediaUsage::query()->where('usable_type', $version->getMorphClass())->where('usable_id', $version->getKey())->delete();
        foreach ($urls as $field => $url) {
            $asset = MediaAsset::findByUrl($url);
            if ($asset !== null) {
                MediaUsage::query()->create([
                    'media_asset_id' => $asset->id,
                    'usable_type' => $version->getMorphClass(),
                    'usable_id' => $version->getKey(),
                    'field' => $field,
                    'state' => $state,
                ]);
            }
        }
    }
}
