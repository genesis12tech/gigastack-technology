<?php

namespace App\Domain\Settings\Data;

use App\Domain\Content\Data\Attributes\RequiredKey;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation as V;
use Spatie\LaravelData\Data;

/**
 * Homepage & layout (reference data-k home.*). video is the pasted MP4 link; uploads are in files.
 */
final class HomeSettingsData extends Data
{
    /** Empty, or an https link to an .mp4 file. */
    public const string VIDEO_LINK = '~^(https://[^\s]+\.mp4([?#][^\s]*)?)?$~i';

    /**
     * @param  list<HomeSectionData>  $sections
     */
    public function __construct(
        #[V\In(['image', 'video', 'wash', 'dark'])]
        public string $heroBg,
        #[RequiredKey, V\Regex(self::VIDEO_LINK)]
        public string $video,
        #[V\Between(0, 70)]
        public int $overlay,
        #[RequiredKey]
        public string $heroColour,
        #[V\In([1140, 1280, 1440])]
        public int $container,
        #[V\In(['s', 'm', 'l'])]
        public string $space,
        #[V\In(['wash', 'plain', 'dark'])]
        public string $banner,
        #[RequiredKey, DataCollectionOf(HomeSectionData::class)]
        public array $sections,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return ['video.regex' => 'Paste an https link to an .mp4 file.'];
    }
}
