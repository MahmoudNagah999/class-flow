<?php

namespace Database\Factories;

use App\Models\AcademicLevel;
use App\Models\Grade;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Grade>
 */
class GradeFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'academic_level_id' => AcademicLevel::factory(),
            'name_ar' => fake()->unique()->word(),
            'name_en' => fake()->unique()->word(),
            'sort_order' => 1,
        ];
    }
}
