<?php

namespace App\Enums;

enum ChargeType: string
{
    case Monthly = 'monthly';
    case PerSession = 'per_session';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => __('app.enums.charge_type.monthly'),
            self::PerSession => __('app.enums.charge_type.per_session'),
        };
    }
}
