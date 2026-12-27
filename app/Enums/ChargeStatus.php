<?php

namespace App\Enums;

enum ChargeStatus: string
{
    case Valid = 'valid';
    case Cancelled = 'cancelled';
    case Void = 'void';

    public function label(): string
    {
        return match ($this) {
            self::Valid => __('app.enums.charge_status.valid'),
            self::Cancelled => __('app.enums.charge_status.cancelled'),
            self::Void => __('app.enums.charge_status.void'),
        };
    }
}
