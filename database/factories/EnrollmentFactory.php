<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TeachingGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'teaching_group_id' => TeachingGroup::factory(),
            'billing_type' => 'per_session',
            'agreed_price' => fake()->randomFloat(2, 50, 500),
            'status' => 'active',
            'enrolled_at' => now(),
        ];
    }
}
