<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case Card = 'card';
    case MobileWallet = 'mobile_wallet';
    case InstaPay = 'insta_pay';
    case VodafoneCash = 'vodafone_cash';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::BankTransfer => 'Bank transfer',
            self::Card => 'Card',
            self::MobileWallet => 'Mobile wallet',
            self::InstaPay => 'InstaPay',
            self::VodafoneCash => 'Vodafone Cash',
            self::Other => 'Other',
        };
    }

    /**
     * All methods offered when recording a student payment.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $method): array => [$method->value => $method->label()])
            ->all();
    }

    /**
     * Methods offered when the platform records a subscription payment.
     *
     * @return array<string, string>
     */
    public static function platformOptions(): array
    {
        return [
            self::InstaPay->value => self::InstaPay->label(),
            self::VodafoneCash->value => self::VodafoneCash->label(),
            self::Cash->value => self::Cash->label(),
            self::BankTransfer->value => self::BankTransfer->label(),
        ];
    }
}
