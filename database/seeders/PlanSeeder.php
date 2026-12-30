<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    /**
     * Create the default plans. Plans are matched by duration, so running the
     * seeder again keeps any name or price edited from the platform panel.
     */
    public function run(): void
    {
        $plans = [
            ['name' => 'شهر', 'duration_days' => 30, 'price' => 300],
            ['name' => '3 شهور', 'duration_days' => 90, 'price' => 800],
            ['name' => '6 شهور', 'duration_days' => 180, 'price' => 1500],
            ['name' => 'سنة', 'duration_days' => 365, 'price' => 3000],
        ];

        foreach ($plans as $plan) {
            Plan::query()->firstOrCreate(
                ['duration_days' => $plan['duration_days']],
                [...$plan, 'is_active' => true],
            );
        }
    }
}
