<?php

namespace Database\Factories;

use App\Domain\Media\Models\MediaAsset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MediaAsset>
 */
class MediaAssetFactory extends Factory
{
    protected $model = MediaAsset::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'original_name' => fake()->word().'.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => fake()->numberBetween(20_000, 5_000_000),
            'width' => 1600,
            'height' => 900,
            'alt' => fake()->sentence(),
        ];
    }

    /**
     * An asset with a real image file in the library, drawn with GD. Needs a "media" disk (Storage::fake('media')).
     *
     * @param  positive-int  $width
     * @param  positive-int  $height
     * @param  'png'|'jpg'|'webp'  $type
     */
    public function withFile(int $width = 1200, int $height = 800, string $type = 'png', string $name = 'photo.png'): static
    {
        $mime = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'webp' => 'image/webp'][$type];

        return $this
            ->state(['original_name' => $name, 'mime_type' => $mime, 'width' => $width, 'height' => $height])
            ->afterCreating(function (MediaAsset $asset) use ($width, $height, $type, $name): void {
                $image = imagecreatetruecolor($width, $height);
                imagefill($image, 0, 0, (int) imagecolorallocate($image, 40, 90, 160));
                $path = tempnam(sys_get_temp_dir(), 'media').'.'.$type;
                match ($type) {
                    'png' => imagepng($image, $path),
                    'jpg' => imagejpeg($image, $path),
                    'webp' => imagewebp($image, $path),
                };

                $media = $asset->addMedia($path)->usingName(pathinfo($name, PATHINFO_FILENAME))
                    ->usingFileName($name)->toMediaCollection(MediaAsset::COLLECTION);
                $asset->forceFill(['size_bytes' => $media->size])->saveQuietly();
            });
    }
}
