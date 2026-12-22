<?php

namespace Database\Factories;

use App\Enums\SessionType;
use App\Models\Schedule;
use App\Models\Session;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Session>
 */
class SessionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teaching_group_id' => fn (array $attributes) => Schedule::query()
                ->find($attributes['schedule_id'])
                ?->teaching_group_id,
            'schedule_id' => Schedule::factory(),
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHour(),
            'status' => 'scheduled',
            'type' => SessionType::Regular,
        ];
    }
}
