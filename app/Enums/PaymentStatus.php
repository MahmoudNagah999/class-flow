<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Valid = 'valid';
    case Cancelled = 'cancelled';
    case Void = 'void';
}
