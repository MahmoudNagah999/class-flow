<?php

namespace App\Enums;

enum SessionStatus: string
{
    case Scheduled = 'scheduled';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => __('app.enums.session_status.scheduled'),
            self::Completed => __('app.enums.session_status.completed'),
            self::Cancelled => __('app.enums.session_status.cancelled'),
        };
    }
}
