<?php

namespace Database\Factories;

use App\Domain\Content\Enums\ContentStatus;
use App\Domain\Content\Models\LegalPage;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LegalPage>
 */
class LegalPageFactory extends Factory
{
    protected $model = LegalPage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(3),
            'title' => fake()->sentence(3),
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
