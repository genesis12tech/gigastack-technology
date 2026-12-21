<?php

namespace Database\Factories;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Enums\SubServiceLayout;
use App\Domain\Content\Models\Service;
use App\Domain\Content\Models\SubService;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubService>
 */
class SubServiceFactory extends Factory
{
    protected $model = SubService::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'slug' => fake()->unique()->slug(3),
            'title' => fake()->words(3, true),
            'layout' => SubServiceLayout::Sections,
            'position' => fake()->numberBetween(1, 9),
            'status' => ContentStatus::Draft,
            'draft' => ['title' => fake()->sentence(3)],
            'published' => null,
        ];
    }

    /**
     * Published by the given user (or a new one), with the draft copied to published.
     */
    public function published(?User $by = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ContentStatus::Published,
            'published' => $attributes['draft'],
            'published_at' => now(),
            'published_by' => $by ?? User::factory(),
        ]);
    }
}
