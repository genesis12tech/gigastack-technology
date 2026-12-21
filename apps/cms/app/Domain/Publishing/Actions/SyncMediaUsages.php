<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Media\Models\MediaAsset;
use App\Domain\Media\Models\MediaUsage;
use App\Domain\Publishing\MediaReferences;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;

/**
 * Rebuilds an item's media_usages rows from its draft and published payloads (FR-C08): one row per
 * library image, field and state. Website paths that are not library images are not counted;
 * removed images are, so Undo brings an image back with its usages.
 */
final class SyncMediaUsages
{
    public function handle(Model&Publishable $item): void
    {
        $rows = [];
        foreach (['draft', 'published'] as $state) {
            $payload = $item->getAttribute($state);
            if (! is_array($payload)) {
                continue;
            }
            foreach (MediaReferences::find($payload) as $field => $media) {
                $asset = MediaAsset::findByUrl((string) $media['url']);
                if ($asset !== null) {
                    $rows["{$asset->id}|{$field}|{$state}"] = ['media_asset_id' => $asset->id, 'field' => $field, 'state' => $state];
                }
            }
        }

        $usages = MediaUsage::query()->where('usable_type', $item->getMorphClass())->where('usable_id', $item->getKey());
        $usages->delete();

        foreach ($rows as $row) {
            MediaUsage::query()->create([...$row, 'usable_type' => $item->getMorphClass(), 'usable_id' => $item->getKey()]);
        }
    }
}
