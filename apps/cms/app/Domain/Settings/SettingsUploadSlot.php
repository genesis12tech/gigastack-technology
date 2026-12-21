<?php

namespace App\Domain\Settings;

use App\Domain\Media\MediaRules;
use App\Domain\Media\MediaType;
use App\Domain\Media\Mp4Duration;
use App\Domain\Media\SvgSanitiser;

/**
 * The Site Settings upload slots, named by their key in draft.files, with the reference's on-screen checks
 * (reference/cms site-settings: the upload tiles' change handler): the size limit, square icons, minimum
 * sizes and, for the hero video, MP4 under 8 MB and 20 seconds.
 */
enum SettingsUploadSlot: string
{
    case Logo = 'logo';
    case LogoAlt = 'logoAlt';
    case LogoFoot = 'logoFoot';
    case Fav = 'fav';
    case Touch = 'touch';
    case Hero = 'hero';
    case Og = 'og';
    case Video = 'videoFile';

    public const string VIDEO_RULE = 'MP4, muted, under 8 MB and 20 seconds.';

    public const int VIDEO_SECONDS = 20;

    /**
     * @return list<string>
     */
    public function mimes(): array
    {
        return match ($this) {
            self::Logo, self::LogoAlt, self::LogoFoot, self::Fav => [...MediaType::RASTER, MediaType::SVG],
            self::Touch, self::Hero, self::Og => MediaType::RASTER,
            self::Video => [MediaType::MP4],
        };
    }

    public function maxMegabytes(): int
    {
        return match ($this) {
            self::Logo, self::LogoAlt, self::LogoFoot, self::Fav, self::Touch => 2,
            self::Hero, self::Og => 5,
            self::Video => 8,
        };
    }

    public function isLogo(): bool
    {
        return in_array($this, [self::Logo, self::LogoAlt, self::LogoFoot], true);
    }

    /**
     * Why the file at $path can't go in this slot, in the reference's words; null when it can.
     */
    public function problem(string $path): ?string
    {
        $mime = MediaType::of($path);
        if ($mime === null || ! in_array($mime, $this->mimes(), true)) {
            return $this->typeMessage();
        }
        $bytes = (int) filesize($path);
        if ($bytes > $this->maxMegabytes() * 1024 * 1024) {
            return 'That file is '.number_format($bytes / 1048576, 1).' MB. The limit here is '.$this->maxMegabytes().' MB.';
        }
        if ($mime === MediaType::MP4) {
            $seconds = Mp4Duration::seconds($path);
            if ($seconds === null) {
                return self::VIDEO_RULE;
            }

            return $seconds >= self::VIDEO_SECONDS ? 'This video is '.(int) round($seconds).' seconds. Use one under '.self::VIDEO_SECONDS.' seconds.' : null;
        }
        if ($mime === MediaType::SVG) {
            return SvgSanitiser::check((string) file_get_contents($path)) ? null : SvgSanitiser::MESSAGE;
        }

        $info = @getimagesize($path);
        if ($info === false) {
            return 'That file couldn’t be read as an image.';
        }

        return $this->sizeProblem($info[0], $info[1]);
    }

    private function sizeProblem(int $width, int $height): ?string
    {
        if (($this === self::Fav || $this === self::Touch) && abs($width - $height) > 2) {
            return "Use a square image — this one is {$width} × {$height} px.";
        }

        return match (true) {
            $this === self::Touch && $width < 180 => 'Use at least 180 × 180 px.',
            $this === self::Og && ($width < 1200 || $height < 600) => 'Use at least 1200 × 630 px so previews stay sharp.',
            $this === self::Hero && $width < 1600 => "Use an image at least 1600 px wide — this one is {$width} px.",
            default => null,
        };
    }

    private function typeMessage(): string
    {
        return match ($this) {
            self::Logo, self::LogoAlt, self::LogoFoot, self::Fav => 'Use a PNG, JPG, WebP or SVG file.',
            self::Touch, self::Hero, self::Og => MediaRules::MESSAGE,
            self::Video => self::VIDEO_RULE,
        };
    }
}
