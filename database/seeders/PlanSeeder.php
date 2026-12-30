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
            ['name' => 'شهر', 'duration_days' => 30, 'name_en' => '1 month', 'description_en' => 'Good for trying the system month by month.', 'description' => 'مناسبة لو حابب تجرب النظام شهر بشهر.', 'price' => 300],
            ['name' => '3 شهور', 'duration_days' => 90, 'name_en' => '3 months', 'description_en' => 'Covers a school term without monthly renewals.', 'description' => 'تغطي ترم دراسي من غير تجديد كل شهر.', 'price' => 900],
            ['name' => '6 شهور', 'duration_days' => 180, 'name_en' => '6 months', 'description_en' => 'For half a year of uninterrupted work.', 'description' => 'لنص سنة من الشغل المتواصل.', 'price' => 1800],
            ['name' => '12 شهر', 'duration_days' => 365, 'name_en' => '12 months', 'description_en' => 'A whole year with a single renewal.', 'description' => 'للسنة كلها بتجديد مرة واحدة.', 'price' => 3600],
        ];

        foreach ($plans as $plan) {
            $record = Plan::query()->firstOrCreate(
                ['duration_days' => $plan['duration_days']],
                [...$plan, 'is_active' => true],
            );

            // Fill the texts of plans seeded before these columns existed,
            // without overwriting anything edited from the platform panel.
            foreach (['name_en', 'description', 'description_en'] as $column) {
                $record->{$column} ??= $plan[$column];
            }

            $record->save();
        }
    }
}
