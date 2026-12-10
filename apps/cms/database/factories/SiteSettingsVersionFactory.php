<?php

namespace Database\Factories;

use App\Domain\Settings\Models\SiteSettingsVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SiteSettingsVersion>
 */
class SiteSettingsVersionFactory extends Factory
{
    protected $model = SiteSettingsVersion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'version' => fake()->unique()->numberBetween(1, 100000),
            'data' => ['brand' => ['name' => 'Gigastack Technology']],
            'published_at' => null,
            'created_by' => null,
        ];
    }
}
