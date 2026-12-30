<?php

namespace App\Filament\Pages;

use App\Actions\SubmitSubscriptionRequest;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionRequestStatus;
use App\Filament\Platform\Resources\Teachers\Actions\RecordPaymentAction;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Models\SubscriptionRequest;
use App\Tenancy\SubscriptionAccess;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

class Subscription extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static ?string $slug = 'subscription';

    protected static ?int $navigationSort = 100;

    protected string $view = 'filament.pages.subscription';

    public static function getNavigationLabel(): string
    {
        return __('billing.title');
    }

    public function getTitle(): string|Htmlable
    {
        return __('billing.title');
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $subscription = app(SubscriptionAccess::class)->subscription();
        $latest = $subscription === null ? null : SubscriptionRequest::query()
            ->with('plan')
            ->where('subscription_id', $subscription->getKey())
            ->latest('id')
            ->first();

        return [
            'plans' => Plan::query()->where('is_active', true)->orderBy('duration_days')->get(),
            'latest' => $latest,
            'canSubscribe' => $subscription !== null
                && ! $subscription->isSuspended()
                && $latest?->status !== SubscriptionRequestStatus::Pending,
            'isSuspended' => $subscription?->isSuspended() ?? false,
            'instructions' => config('billing.payment_instructions'),
        ];
    }

    public function subscribeAction(): Action
    {
        return Action::make('subscribe')
            ->label(__('billing.subscribe'))
            ->modalHeading(__('billing.subscribe'))
            ->modalDescription(config('billing.payment_instructions'))
            ->modalSubmitActionLabel(__('billing.send_request'))
            ->schema([
                Select::make('method')
                    ->label(__('billing.method'))
                    ->options([
                        PaymentMethod::InstaPay->value => PaymentMethod::InstaPay->label(),
                        PaymentMethod::VodafoneCash->value => PaymentMethod::VodafoneCash->label(),
                        PaymentMethod::BankTransfer->value => PaymentMethod::BankTransfer->label(),
                    ])
                    ->required(),
                TextInput::make('reference')
                    ->label(__('billing.reference'))
                    ->maxLength(255),
                FileUpload::make('receipt')
                    ->label(__('billing.receipt'))
                    ->disk(SubscriptionPayment::receiptDisk())
                    ->directory('receipts')
                    ->visibility('private')
                    ->acceptedFileTypes(RecordPaymentAction::RECEIPT_TYPES)
                    ->maxSize(RecordPaymentAction::RECEIPT_MAX_SIZE_KB)
                    ->required(),
            ])
            ->action(function (array $data, array $arguments): void {
                $subscription = app(SubscriptionAccess::class)->subscription();

                abort_if($subscription === null, 403);

                app(SubmitSubscriptionRequest::class)->handle(
                    subscription: $subscription,
                    planId: (int) ($arguments['plan'] ?? 0),
                    method: PaymentMethod::from($data['method']),
                    receiptPath: $data['receipt'],
                    reference: filled($data['reference'] ?? null) ? $data['reference'] : null,
                );

                Notification::make()->title(__('billing.request_sent'))->success()->send();
            });
    }
}
