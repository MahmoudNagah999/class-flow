<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubscriptionPayment>
 */
class SubscriptionPaymentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subscription_id' => Subscription::factory()->active(),
            'plan_id' => Plan::factory(),
            'amount' => fake()->randomFloat(2, 50, 500),
            'method' => fake()->randomElement(PaymentMethod::cases()),
            'reference' => fake()->optional()->bothify('SUB-####??'),
            'receipt_path' => null,
            'paid_at' => now(),
        ];
    }
}
