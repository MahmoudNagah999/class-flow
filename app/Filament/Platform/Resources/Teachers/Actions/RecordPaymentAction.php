<?php

namespace App\Filament\Platform\Resources\Teachers\Actions;

use App\Actions\RecordSubscriptionPayment;
use App\Enums\PaymentMethod;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\User;
use App\Support\Currency;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class RecordPaymentAction
{
    /**
     * Maximum receipt size in kilobytes.
     */
    public const RECEIPT_MAX_SIZE_KB = 5120;

    /**
     * Receipt types accepted for a subscription payment.
     *
     * @var array<int, string>
     */
    public const RECEIPT_TYPES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/pdf',
    ];

    /**
     * Plans that may be picked when recording a payment. Inactive plans are
     * never selectable.
     *
     * @return array<int|string, string>
     */
    public static function activePlanOptions(): array
    {
        return Plan::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Plan $plan): array => [
                $plan->getKey() => __('platform.plan_option', [
                    'name' => $plan->display_name,
                    'days' => $plan->duration_days,
                    'price' => Currency::format($plan->price, decimals: 0),
                ]),
            ])
            ->all();
    }

    public static function make(): Action
    {
        return Action::make('recordPayment')
            ->label(__('platform.record_payment'))
            ->icon(Heroicon::OutlinedBanknotes)
            ->modalHeading(__('platform.record_subscription_payment'))
            ->modalSubmitActionLabel(__('platform.record_payment'))
            ->requiresConfirmation()
            ->visible(fn (User $record): bool => $record->subscription() !== null)
            ->schema([
                Select::make('plan_id')
                    ->label(__('platform.plan'))
                    ->options(fn (): array => self::activePlanOptions())
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (int|string|null $state, Set $set): void {
                        $set('amount', Plan::query()->find($state)?->price);
                    }),
                TextInput::make('amount')
                    ->label(__('platform.amount'))
                    ->numeric()
                    ->required()
                    ->minValue(0.01)
                    ->prefix(fn (): string => Currency::symbol())
                    ->default(fn (User $record): ?string => $record->subscription()?->plan?->price),
                Select::make('method')
                    ->label(__('platform.payment_method'))
                    ->options(PaymentMethod::platformOptions())
                    ->default(PaymentMethod::InstaPay->value)
                    ->required(),
                TextInput::make('reference')
                    ->label(__('platform.reference'))
                    ->maxLength(255),
                FileUpload::make('receipt')
                    ->label(__('platform.receipt'))
                    ->disk(SubscriptionPayment::receiptDisk())
                    ->directory('receipts')
                    ->visibility('private')
                    ->acceptedFileTypes(self::RECEIPT_TYPES)
                    ->maxSize(self::RECEIPT_MAX_SIZE_KB),
                DateTimePicker::make('paid_at')
                    ->label(__('platform.paid_at'))
                    ->seconds(false)
                    ->required()
                    ->default(fn (): string => now()->toDateTimeString()),
            ])
            ->action(function (User $record, array $data): void {
                $subscription = $record->subscription();

                if ($subscription === null) {
                    Notification::make()
                        ->title(__('platform.no_subscription_found'))
                        ->body(__('platform.nothing_to_renew'))
                        ->danger()
                        ->send();

                    return;
                }

                $payment = app(RecordSubscriptionPayment::class)->handle(
                    subscription: $subscription,
                    plan: (int) ($data['plan_id'] ?? 0),
                    amount: (string) ($data['amount'] ?? 0),
                    method: (string) ($data['method'] ?? PaymentMethod::InstaPay->value),
                    reference: self::filledString($data['reference'] ?? null),
                    receiptPath: self::filledString($data['receipt'] ?? null),
                    paidAt: self::filledString($data['paid_at'] ?? null),
                );

                Notification::make()
                    ->title(__('platform.payment_recorded'))
                    ->body(__('platform.ends_now', ['date' => $payment->subscription?->ends_at?->toDateTimeString()]))
                    ->success()
                    ->send();
            });
    }

    private static function filledString(mixed $value): ?string
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        return $value;
    }
}
