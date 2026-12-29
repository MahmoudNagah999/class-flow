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
                $plan->getKey() => "{$plan->name} ({$plan->duration_days} days, ".Currency::format($plan->price).')',
            ])
            ->all();
    }

    public static function make(): Action
    {
        return Action::make('recordPayment')
            ->label('Record payment')
            ->icon(Heroicon::OutlinedBanknotes)
            ->modalHeading('Record subscription payment')
            ->modalSubmitActionLabel('Record payment')
            ->requiresConfirmation()
            ->visible(fn (User $record): bool => $record->subscription() !== null)
            ->schema([
                Select::make('plan_id')
                    ->label('Plan')
                    ->options(fn (): array => self::activePlanOptions())
                    ->required()
                    ->live()
                    ->afterStateUpdated(function (int|string|null $state, Set $set): void {
                        $set('amount', Plan::query()->find($state)?->price);
                    }),
                TextInput::make('amount')
                    ->label('Amount')
                    ->numeric()
                    ->required()
                    ->minValue(0.01)
                    ->prefix(fn (): string => Currency::symbol())
                    ->default(fn (User $record): ?string => $record->subscription()?->plan?->price),
                Select::make('method')
                    ->label('Payment method')
                    ->options(PaymentMethod::platformOptions())
                    ->default(PaymentMethod::InstaPay->value)
                    ->required(),
                TextInput::make('reference')
                    ->label('Reference')
                    ->maxLength(255),
                FileUpload::make('receipt')
                    ->label('Receipt')
                    ->disk(SubscriptionPayment::receiptDisk())
                    ->directory('receipts')
                    ->visibility('private')
                    ->acceptedFileTypes(self::RECEIPT_TYPES)
                    ->maxSize(self::RECEIPT_MAX_SIZE_KB),
                DateTimePicker::make('paid_at')
                    ->label('Paid at')
                    ->seconds(false)
                    ->required()
                    ->default(fn (): string => now()->toDateTimeString()),
            ])
            ->action(function (User $record, array $data): void {
                $subscription = $record->subscription();

                if ($subscription === null) {
                    Notification::make()
                        ->title('No subscription found')
                        ->body('This teacher has no workspace subscription to renew.')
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
                    ->title('Payment recorded')
                    ->body('The subscription now ends at '.$payment->subscription?->ends_at?->toDateTimeString().'.')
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
