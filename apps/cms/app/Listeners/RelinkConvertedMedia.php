<?php

namespace App\Listeners;

use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\Actions\RelinkMedia;
use App\Domain\Publishing\Actions\RevalidateFrontend;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

/**
 * When the last WebP size of a library image is made, the pages using it get the sizes (FR-C08). This runs
 * in a queue worker, which never reaches the end of a request, so the website is refreshed here.
 */
final class RelinkConvertedMedia
{
    public function __construct(
        private readonly RelinkMedia $relink,
        private readonly RevalidateFrontend $revalidate,
    ) {}

    public function handle(ConversionHasBeenCompletedEvent $event): void
    {
        $media = $event->media;
        $asset = $media->model;
        if (! $asset instanceof MediaAsset || $media->collection_name !== MediaAsset::COLLECTION) {
            return;
        }

        foreach (MediaAsset::WIDTHS as $width) {
            if (! $media->hasGeneratedConversion("w{$width}")) {
                return;
            }
        }

        $this->relink->handle($asset);
        $this->revalidate->flush();
    }
}
