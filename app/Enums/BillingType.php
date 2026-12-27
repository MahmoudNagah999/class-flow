<?php

namespace App\Enums;

enum BillingType: string
{
    case PerSession = 'per_session';
    case Monthly = 'monthly';

    public function label(): string
    {
        return match ($this) {
            self::PerSession => __('app.enums.billing_type.per_session'),
            self::Monthly => __('app.enums.billing_type.monthly'),
        };
    }
}
