<?php

namespace App\Enums;

enum ScheduleRecurrence: string
{
    case Daily = 'daily';
    case Weekly = 'weekly';

    public function label(): string
    {
        return match ($this) {
            self::Daily => __('app.enums.schedule_recurrence.daily'),
            self::Weekly => __('app.enums.schedule_recurrence.weekly'),
        };
    }
}
