<?php

namespace Database\Factories;

use App\Domain\Content\Models\Page;
use App\Domain\Media\Models\MediaAsset;
use App\Domain\Media\Models\MediaUsage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MediaUsage>
 */
class MediaUsageFactory extends Factory
{
    protected $model = MediaUsage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'media_asset_id' => MediaAsset::factory(),
            'usable_type' => 'page',
            'usable_id' => Page::factory(),
            'field' => 'hero.image',
        ];
    }
}
