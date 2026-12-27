<?php

namespace App\Enums;

enum StudentStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Left = 'left';
    case Transferred = 'transferred';
    case Graduated = 'graduated';

    public function label(): string
    {
        return match ($this) {
            self::Active => __('app.enums.student_status.active'),
            self::Inactive => __('app.enums.student_status.inactive'),
            self::Left => __('app.enums.student_status.left'),
            self::Transferred => __('app.enums.student_status.transferred'),
            self::Graduated => __('app.enums.student_status.graduated'),
        };
    }
}
