<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Trial = 'trial';
    case Active = 'active';
    case Expired = 'expired';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Trial => __('platform.trial'),
            self::Active => __('platform.active'),
            self::Expired => __('platform.expired'),
            self::Suspended => __('platform.suspended'),
        };
    }

    /**
     * Filament badge color used to display the status.
     */
    public function color(): string
    {
        return match ($this) {
            self::Trial => 'info',
            self::Active => 'success',
            self::Expired => 'danger',
            self::Suspended => 'warning',
        };
    }
}
