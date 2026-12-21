<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\MediaData;
use Spatie\LaravelData\Data;

/**
 * The uploaded files (reference draft.files), each a contract Media object
 * ({url, width, height, alt, srcset}) or null. videoFile is an uploaded hero MP4 as {url}; the hero image is its poster.
 */
final class SettingsFilesData extends Data
{
    /**
     * @param  array{url: string}|null  $videoFile
     */
    public function __construct(
        public ?MediaData $logo,
        public ?MediaData $logoAlt,
        public ?MediaData $logoFoot,
        public ?MediaData $fav,
        public ?string $ico,
        public ?MediaData $touch,
        public ?MediaData $hero,
        public ?array $videoFile,
        public ?MediaData $og,
    ) {}
}
