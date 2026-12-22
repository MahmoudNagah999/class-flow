<?php

namespace App\Enums;

enum SessionType: string
{
    case Regular = 'regular';
    case Makeup = 'makeup';
    case Extra = 'extra';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular',
            self::Makeup => 'Makeup',
            self::Extra => 'Extra',
        };
    }
}
