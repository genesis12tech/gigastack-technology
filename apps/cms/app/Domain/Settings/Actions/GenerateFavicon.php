<?php

namespace App\Domain\Settings\Actions;

use App\Domain\Media\MediaType;
use App\Domain\Media\Models\MediaAsset;
use Illuminate\Support\Facades\Storage;

/**
 * "ICO created" (reference/cms site-settings, Branding › Favicon): a 48 × 48 favicon.ico (one PNG image in
 * an ICO container) written with GD beside the favicon's original on the media disk. An SVG favicon gets
 * none, because GD can't draw SVG.
 */
final class GenerateFavicon
{
    public const int SIZE = 48;

    /**
     * @return string|null the ICO's public URL
     */
    public function handle(MediaAsset $favicon): ?string
    {
        $file = $favicon->original();
        if ($file === null || ! in_array($favicon->mime_type, MediaType::RASTER, true)) {
            return null;
        }
        $disk = Storage::disk($file->disk);
        $source = @imagecreatefromstring((string) $disk->get($file->getPathRelativeToRoot()));
        if ($source === false) {
            return null;
        }

        $icon = imagecreatetruecolor(self::SIZE, self::SIZE);
        imagealphablending($icon, false);
        imagesavealpha($icon, true);
        imagefill($icon, 0, 0, (int) imagecolorallocatealpha($icon, 0, 0, 0, 127));
        imagecopyresampled($icon, $source, 0, 0, 0, 0, self::SIZE, self::SIZE, imagesx($source), imagesy($source));
        ob_start();
        imagepng($icon);
        $png = (string) ob_get_clean();

        // ICONDIR (reserved, type 1 = icon, 1 image) + ICONDIRENTRY (48 × 48, no palette, 1 plane, 32 bpp,
        // data size, data offset 6 + 16) + the PNG.
        $ico = pack('vvv', 0, 1, 1).pack('CCCCvvVV', self::SIZE, self::SIZE, 0, 0, 1, 32, strlen($png), 22).$png;
        $path = dirname($file->getPathRelativeToRoot()).'/favicon.ico';
        $disk->put($path, $ico);

        return $disk->url($path);
    }
}
