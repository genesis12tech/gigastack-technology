<?php

namespace Database\Factories;

use App\Domain\Content\Models\Page;
use App\Domain\Publishing\Models\ContentRevision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContentRevision>
 */
class ContentRevisionFactory extends Factory
{
    protected $model = ContentRevision::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'revisionable_type' => 'page',
            'revisionable_id' => Page::factory(),
            'revision' => 1,
            'payload' => ['title' => fake()->sentence(3)],
            'published_by' => null,
        ];
    }
}
