<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('app.enums.enrollment_status.active'),
            self::Cancelled => __('app.enums.enrollment_status.cancelled'),
        };
    }
}
