<?php

namespace App\Enums;

enum GroupType: string
{
    case Group = 'group';
    case Individual = 'individual';

    public function label(): string
    {
        return match ($this) {
            self::Group => __('app.enums.group_type.group'),
            self::Individual => __('app.enums.group_type.individual'),
        };
    }
}
