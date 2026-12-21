<?php

namespace App\Domain\Media\Actions;

use App\Domain\Media\Models\MediaAsset;
use App\Models\User;

/**
 * Undo for a removal (FR-C08): an image removed less than UNDO_SECONDS ago comes back with its usages.
 * Later, or once it has been purged or already restored, nothing happens and false is returned.
 */
final class RestoreMedia
{
    public const int UNDO_SECONDS = 30;

    public function handle(string $assetId, User $by): bool
    {
        $asset = MediaAsset::onlyTrashed()->whereKey($assetId)->first();
        if ($asset === null || $asset->deleted_at === null || $asset->deleted_at->lte(now()->subSeconds(self::UNDO_SECONDS))) {
            return false;
        }

        $asset->restore();

        activity()->performedOn($asset)->causedBy($by)->event('restored')->log('Restored '.$asset->original_name);

        return true;
    }
}
