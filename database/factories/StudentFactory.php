<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();

        return [
            'student_code' => fake()->unique()->bothify('STU-####'),
            'name' => trim($firstName.' '.$lastName),
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => fake()->optional()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'date_of_birth' => fake()->optional()->date(),
            'gender' => fake()->optional()->randomElement(['male', 'female']),
            'address' => fake()->optional()->address(),
            'status' => 'active',
            'parent_name' => fake()->optional()->name(),
            'parent_phone' => fake()->optional()->phoneNumber(),
            'parent_email' => fake()->optional()->safeEmail(),
            'parent_relationship' => fake()->optional()->randomElement(['Parent', 'Guardian']),
            'notes' => fake()->optional()->sentence(),
        ];
    }
}
