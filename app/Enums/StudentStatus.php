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
            self::Active => 'Active',
            self::Inactive => 'Inactive',
            self::Left => 'Left',
            self::Transferred => 'Transferred',
            self::Graduated => 'Graduated',
        };
    }
}
