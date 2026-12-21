<?php

namespace App\Domain\Media;

use App\Domain\Media\Models\MediaAsset;
use DomainException;

/**
 * A library image cannot be removed while published pages use it (FR-C08, product owner 2026-12-14).
 */
final class MediaInUse extends DomainException
{
    public static function onPublishedPages(MediaAsset $asset, int $pages): self
    {
        $noun = $pages === 1 ? 'page' : 'pages';

        return new self("{$asset->original_name} is used on {$pages} published {$noun}. Choose another image there first.");
    }
}
