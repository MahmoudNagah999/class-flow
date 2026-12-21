<?php

namespace App\Enums;

enum GroupType: string
{
    case Group = 'group';
    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::Group => 'Group',
            self::Individual => 'Individual',
        };
    }
}
