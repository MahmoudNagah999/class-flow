<?php

namespace Database\Factories;

use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Models\Schedule;
use App\Models\TeachingGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Schedule>
 */
class ScheduleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'teaching_group_id' => TeachingGroup::factory(),
            'recurrence' => ScheduleRecurrence::Weekly,
            'interval' => 1,
            'weekdays' => [1, 3, 5],
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addMonths(3)->toDateString(),
            'start_time' => '16:00',
            'end_time' => '17:00',
            'status' => ScheduleStatus::Active,
        ];
    }
}
