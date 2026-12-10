<?php

namespace Database\Factories;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Enums\InsightTopic;
use App\Domain\Content\Models\Insight;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Insight>
 */
class InsightFactory extends Factory
{
    protected $model = Insight::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(4),
            'title' => fake()->sentence(6),
            'topic' => fake()->randomElement(InsightTopic::cases()),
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
