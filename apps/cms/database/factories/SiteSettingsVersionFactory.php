<?php

namespace Database\Factories;

use App\Domain\Settings\Enums\SettingsStatus;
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
            'status' => SettingsStatus::Archived,
            'data' => ['brand' => ['name' => 'Gigastack Technology']],
            'published_at' => now(),
            'created_by' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => SettingsStatus::Draft, 'draft_key' => SiteSettingsVersion::DRAFT_KEY, 'published_at' => null]);
    }

    public function published(): static
    {
        return $this->state(['status' => SettingsStatus::Published, 'published_at' => now()]);
    }

    public function archived(): static
    {
        return $this->state(['status' => SettingsStatus::Archived]);
    }
}
