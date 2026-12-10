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
            'disk' => 'public',
            'path' => 'media/'.fake()->unique()->uuid().'.webp',
            'original_name' => fake()->word().'.jpg',
            'mime_type' => 'image/webp',
            'size_bytes' => fake()->numberBetween(20_000, 5_000_000),
            'width' => 1600,
            'height' => 900,
            'alt' => fake()->sentence(),
        ];
    }
}
