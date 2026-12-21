<?php

namespace App\Enums;

enum ChargeStatus: string
{
    case Valid = 'valid';
    case Cancelled = 'cancelled';
    case Void = 'void';
}
