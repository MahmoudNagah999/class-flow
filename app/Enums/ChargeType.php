<?php

namespace App\Enums;

enum ChargeType: string
{
    case Monthly = 'monthly';
    case PerSession = 'per_session';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Monthly',
            self::PerSession => 'Per session',
        };
    }
}
