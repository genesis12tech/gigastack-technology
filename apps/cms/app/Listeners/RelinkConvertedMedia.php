<?php

namespace App\Listeners;

use App\Domain\Media\Models\MediaAsset;
use App\Domain\Publishing\Actions\RelinkMedia;
use Spatie\MediaLibrary\Conversions\Events\ConversionHasBeenCompletedEvent;

/**
 * When the last WebP size of a library image is made, the pages using it get the sizes (FR-C08).
 */
final class RelinkConvertedMedia
{
    public function __construct(private readonly RelinkMedia $relink) {}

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
    }
}
