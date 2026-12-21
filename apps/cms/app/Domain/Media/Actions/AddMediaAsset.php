<?php

namespace App\Domain\Media\Actions;

use App\Domain\Media\MediaType;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Media\SvgSanitiser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Adds a validated file to the media library (FR-C08). The original is kept; the WebP sizes of an image
 * are made on the queue. The stored file name is a safe slug of the uploaded name.
 *
 * The library takes JPG, PNG and WebP. A caller may allow more (Site Settings: SVG logos, an MP4 hero
 * video): an SVG is stored as it is once SvgSanitiser passes it, an MP4 as it is.
 */
final class AddMediaAsset
{
    private const array EXTENSIONS = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', MediaType::SVG => 'svg', MediaType::MP4 => 'mp4'];

    /**
     * @param  list<string>|null  $allowedMimes  null: the library's JPG, PNG and WebP
     */
    public function handle(string $localPath, string $originalName, ?User $by, ?array $allowedMimes = null): MediaAsset
    {
        $mime = MediaType::of($localPath) ?? throw new \InvalidArgumentException("Not an image: {$originalName}");
        if (! in_array($mime, $allowedMimes ?? MediaType::RASTER, true) || ! isset(self::EXTENSIONS[$mime])) {
            throw new \InvalidArgumentException("Not an accepted file type ({$mime}): {$originalName}");
        }
        [$width, $height] = $this->size($localPath, $mime, $originalName);
        $extension = self::EXTENSIONS[$mime];
        $base = pathinfo($originalName, PATHINFO_FILENAME);
        $slug = Str::limit(Str::slug($base), 100, '') ?: ($mime === MediaType::MP4 ? 'video' : 'image');

        return DB::transaction(function () use ($localPath, $originalName, $width, $height, $mime, $extension, $base, $slug, $by): MediaAsset {
            $asset = MediaAsset::query()->create([
                'original_name' => mb_substr($originalName, 0, 255),
                'mime_type' => $mime,
                'size_bytes' => (int) filesize($localPath),
                'width' => $width,
                'height' => $height,
            ]);

            $asset->addMedia($localPath)
                ->usingName(mb_substr($base, 0, 255))
                ->usingFileName("{$slug}.{$extension}")
                ->toMediaCollection(MediaAsset::COLLECTION);

            activity()->performedOn($asset)->causedBy($by)->event('uploaded')->log('Uploaded '.$asset->original_name);

            return $asset;
        });
    }

    /**
     * Width and height in px: from the image, from an SVG's width/height or viewBox, 0 × 0 for a video.
     *
     * @return array{0: int, 1: int}
     */
    private function size(string $path, string $mime, string $name): array
    {
        if ($mime === MediaType::MP4) {
            return [0, 0];
        }
        if ($mime === MediaType::SVG) {
            $svg = (string) file_get_contents($path);
            if (! SvgSanitiser::check($svg)) {
                throw new \InvalidArgumentException(SvgSanitiser::MESSAGE);
            }

            return self::svgSize($svg);
        }
        $info = @getimagesize($path);
        if ($info === false) {
            throw new \InvalidArgumentException("Not an image: {$name}");
        }

        return [$info[0], $info[1]];
    }

    /**
     * @return array{0: int, 1: int}
     */
    public static function svgSize(string $svg): array
    {
        $attribute = function (string $name) use ($svg): ?float {
            return preg_match('/<svg\b[^>]*\s'.$name.'\s*=\s*["\']\s*([\d.]+)\s*(px)?\s*["\']/i', $svg, $m) === 1 ? (float) $m[1] : null;
        };
        $width = $attribute('width');
        $height = $attribute('height');
        if (($width === null || $height === null) && preg_match('/<svg\b[^>]*\sviewBox\s*=\s*["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)\s*["\']/i', $svg, $m) === 1) {
            $width ??= (float) $m[1];
            $height ??= (float) $m[2];
        }

        return [(int) round($width ?? 0), (int) round($height ?? 0)];
    }
}
