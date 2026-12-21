<?php

namespace Database\Factories;

use App\Models\TeachingGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TeachingGroup>
 */
class TeachingGroupFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'group_type' => 'group',
            'default_billing_type' => 'per_session',
            'default_price' => fake()->randomFloat(2, 50, 500),
            'status' => 'active',
        ];
    }
}
