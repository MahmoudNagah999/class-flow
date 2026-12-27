<?php

namespace App\Enums;

enum ScheduleStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('app.enums.schedule_status.active'),
            self::Cancelled => __('app.enums.schedule_status.cancelled'),
        };
    }
}
