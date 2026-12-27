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
            self::Cash => __('app.enums.payment_method.cash'),
            self::BankTransfer => __('app.enums.payment_method.bank_transfer'),
            self::Card => __('app.enums.payment_method.card'),
            self::MobileWallet => __('app.enums.payment_method.mobile_wallet'),
            self::InstaPay => __('app.enums.payment_method.insta_pay'),
            self::VodafoneCash => __('app.enums.payment_method.vodafone_cash'),
            self::Other => __('app.enums.payment_method.other'),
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
