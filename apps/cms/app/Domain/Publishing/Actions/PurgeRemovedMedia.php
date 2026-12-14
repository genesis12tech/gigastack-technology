<?php

namespace App\Domain\Publishing\Actions;

use App\Domain\Media\Actions\RestoreMedia;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\MediaReferences;
use App\Domain\Publishing\Publishable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Deletes images removed RestoreMedia::UNDO_SECONDS or more ago (FR-C08): drafts that still use one
 * lose it (a gallery drops the item), then the asset and its files go. Published pages never hold a
 * removed image: removal is refused while they use it, and publishing is refused while a draft does.
 */
final class PurgeRemovedMedia
{
    public function __construct(private readonly SaveDraft $saveDraft) {}

    /**
     * @return int how many images were purged
     */
    public function handle(): int
    {
        $purged = 0;
        $due = MediaAsset::onlyTrashed()->where('deleted_at', '<=', now()->subSeconds(RestoreMedia::UNDO_SECONDS));

        foreach ($due->lazyById() as $asset) {
            if ($asset->usages()->where('state', 'published')->exists()) {
                Log::warning('A removed image is still on a published page; it is kept.', ['asset' => $asset->getKey()]);

                continue;
            }

            $url = $asset->original()?->getUrl();
            if ($url !== null) {
                foreach ($asset->usages()->where('state', 'draft')->with('usable')->get() as $usage) {
                    $item = $usage->usable;
                    if ($item instanceof Model && $item instanceof Publishable && is_array($draft = $item->getAttribute('draft'))) {
                        $cleared = MediaReferences::replace($draft, fn (array $media): ?array => $media['url'] === $url ? null : $media);
                        if ($cleared !== $draft) {
                            $this->saveDraft->handle($item, $cleared);
                        }
                    }
                }
            }

            $asset->forceDelete();
            $purged++;
        }

        return $purged;
    }
}
