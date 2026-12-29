<?php

namespace App\Support;

final class Currency
{
    public static function code(): string
    {
        return (string) config('currency.code', 'EGP');
    }

    public static function symbol(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $symbols = (array) config('currency.symbols', []);

        return (string) ($symbols[$locale]
            ?? $symbols[config('app.fallback_locale', 'en')]
            ?? self::code());
    }

    public static function format(int|float|string|null $amount, ?string $locale = null, ?int $decimals = null): ?string
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        if (! is_numeric($amount)) {
            return (string) $amount;
        }

        $decimals ??= (int) config('currency.decimals', 2);

        return number_format((float) $amount, $decimals, '.', ',').' '.self::symbol($locale);
    }
}
