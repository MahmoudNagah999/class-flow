<?php

namespace Database\Factories;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Models\Charge;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Charge>
 */
class ChargeFactory extends Factory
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
            'charge_type' => ChargeType::Monthly,
            'status' => ChargeStatus::Valid,
            'amount' => fake()->randomFloat(2, 1, 1000),
            'billing_period' => fake()->optional()->date('Y-m'),
            'due_date' => fake()->optional()->date(),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
