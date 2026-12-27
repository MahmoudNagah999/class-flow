<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Valid = 'valid';
    case Cancelled = 'cancelled';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Valid => __('app.enums.payment_status.valid'),
            self::Cancelled => __('app.enums.payment_status.cancelled'),
            self::Void => __('app.enums.payment_status.void'),
        };
    }
}
