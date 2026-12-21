<?php

namespace Database\Factories;

use App\Enums\MaterialType;
use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'type' => MaterialType::Link,
            'external_url' => fake()->url(),
            'is_archived' => false,
        ];
    }
}
