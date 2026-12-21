<?php

namespace Database\Factories;

use App\Domain\Leads\Enums\LeadStatus;
use App\Domain\Leads\Models\Lead;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lead>
 */
class LeadFactory extends Factory
{
    protected $model = Lead::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => fake()->unique()->numerify('LD-####'),
            'status' => LeadStatus::New,
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'company' => fake()->company(),
            'phone' => fake()->numerify('+91 98### #####'),
            'city' => fake()->city(),
            'budget' => 'not-sure',
            'service' => 'web-design',
            'message' => fake()->paragraph(),
            'source_page' => '/contact',
            'idempotency_key' => fake()->unique()->uuid(),
            'read_at' => null,
        ];
    }
}
