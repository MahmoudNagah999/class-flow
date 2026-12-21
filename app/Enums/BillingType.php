<?php

namespace App\Enums;

enum BillingType: string
{
    case PerSession = 'per_session';
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::PerSession => 'Per session',
            self::Monthly => 'Monthly',
        };
    }
}
