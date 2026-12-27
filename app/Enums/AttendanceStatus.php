<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Excused = 'excused';

    public function label(): string
    {
        return match ($this) {
            self::Present => __('app.enums.attendance_status.present'),
            self::Late => __('app.enums.attendance_status.late'),
            self::Absent => __('app.enums.attendance_status.absent'),
            self::Excused => __('app.enums.attendance_status.excused'),
        };
    }

    public function isChargeable(): bool
    {
        return match ($this) {
            self::Present, self::Late => true,
            self::Absent, self::Excused => false,
        };
    }
}
