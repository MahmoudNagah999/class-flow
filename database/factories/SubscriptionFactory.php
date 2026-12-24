<?php

namespace Database\Factories;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Subscription>
 */
class SubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Tenants created through Eloquent events automatically receive a
            // trial subscription, so the default tenant is created quietly.
            'tenant_id' => fn () => Tenant::factory()->createQuietly()->getKey(),
            'plan_id' => null,
            'starts_at' => now(),
            'ends_at' => now()->addDays(7),
            'suspended_at' => null,
        ];
    }

    /**
     * A 7-day trial without a plan.
     */
    public function trial(): static
    {
        return $this->state(fn (array $attributes): array => [
            'plan_id' => null,
            'starts_at' => now(),
            'ends_at' => now()->addDays(7),
            'suspended_at' => null,
        ]);
    }

    /**
     * A paid subscription on a plan that has not ended yet.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'plan_id' => Plan::factory(),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
            'suspended_at' => null,
        ]);
    }

    /**
     * A subscription whose period has already ended.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'plan_id' => Plan::factory(),
            'starts_at' => now()->subDays(40),
            'ends_at' => now()->subDay(),
            'suspended_at' => null,
        ]);
    }

    /**
     * A subscription that has been suspended, regardless of its dates.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'plan_id' => Plan::factory(),
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(30),
            'suspended_at' => now(),
        ]);
    }
}
