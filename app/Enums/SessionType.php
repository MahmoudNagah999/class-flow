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
            self::Regular => __('app.enums.session_type.regular'),
            self::Makeup => __('app.enums.session_type.makeup'),
            self::Extra => __('app.enums.session_type.extra'),
        };
    }
}
