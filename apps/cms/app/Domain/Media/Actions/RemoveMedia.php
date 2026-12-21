<?php

namespace App\Domain\Media\Actions;

use App\Domain\Media\MediaInUse;
use App\Domain\Media\Models\MediaAsset;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Removes an image from the library (FR-C08). Refused while a published page uses it; otherwise
 * soft-deleted, so it can be restored for RestoreMedia::UNDO_SECONDS before the purge deletes it.
 */
final class RemoveMedia
{
    /**
     * @throws MediaInUse
     */
    public function handle(MediaAsset $asset, User $by): void
    {
        DB::transaction(function () use ($asset, $by): void {
            MediaAsset::query()->whereKey($asset->getKey())->lockForUpdate()->first();

            $published = $asset->publishedPagesCount();
            if ($published > 0) {
                throw MediaInUse::onPublishedPages($asset, $published);
            }

            $asset->delete();

            activity()->performedOn($asset)->causedBy($by)->event('removed')->log('Removed '.$asset->original_name);
        });
    }
}
