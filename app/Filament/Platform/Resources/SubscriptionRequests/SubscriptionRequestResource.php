<?php

namespace App\Filament\Platform\Resources\SubscriptionRequests;

use App\Actions\ApproveSubscriptionRequest;
use App\Actions\RejectSubscriptionRequest;
use App\Enums\PaymentMethod;
use App\Enums\SubscriptionRequestStatus;
use App\Filament\Platform\Resources\SubscriptionRequests\Pages\ListSubscriptionRequests;
use App\Models\SubscriptionRequest;
use App\Support\Currency;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class SubscriptionRequestResource extends Resource
{
    protected static ?string $model = SubscriptionRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?string $slug = 'subscription-requests';

    public static function getModelLabel(): string
    {
        return __('billing.request');
    }

    public static function getPluralModelLabel(): string
    {
        return __('billing.requests');
    }

    public static function getNavigationBadge(): ?string
    {
        $count = SubscriptionRequest::query()->where('status', SubscriptionRequestStatus::Pending)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['plan', 'subscription.tenant']))
            ->columns([
                TextColumn::make('subscription.tenant.name')->label(__('billing.workspace')),
                TextColumn::make('plan.display_name')->label(__('billing.plan')),
                TextColumn::make('amount')
                    ->label(__('billing.amount'))
                    ->formatStateUsing(fn (mixed $state): ?string => Currency::format($state, decimals: 0)),
                TextColumn::make('method')
                    ->label(__('billing.method'))
                    ->formatStateUsing(fn (PaymentMethod $state): string => $state->label()),
                TextColumn::make('reference')->label(__('billing.reference'))->placeholder('—'),
                TextColumn::make('status')
                    ->label(__('billing.request_status'))
                    ->badge()
                    ->formatStateUsing(fn (SubscriptionRequestStatus $state): string => $state->label())
                    ->color(fn (SubscriptionRequestStatus $state): string => $state->color()),
                TextColumn::make('created_at')->label(__('billing.sent_at'))->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('billing.request_status'))
                    ->options(collect(SubscriptionRequestStatus::cases())
                        ->mapWithKeys(fn (SubscriptionRequestStatus $status): array => [$status->value => $status->label()])
                        ->all()),
            ])
            ->recordActions([
                Action::make('receipt')
                    ->label(__('billing.receipt'))
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->url(fn (SubscriptionRequest $record): string => route('platform.request-receipts.download', $record)),
                Action::make('approve')
                    ->label(__('billing.approve'))
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheck)
                    ->requiresConfirmation()
                    ->visible(fn (SubscriptionRequest $record): bool => $record->status === SubscriptionRequestStatus::Pending)
                    ->action(function (SubscriptionRequest $record): void {
                        try {
                            $approved = app(ApproveSubscriptionRequest::class)->handle($record);
                        } catch (ValidationException $exception) {
                            Notification::make()->title($exception->getMessage())->danger()->send();

                            return;
                        }

                        if ($approved) {
                            Notification::make()->title(__('billing.approved'))->success()->send();
                        }
                    }),
                Action::make('reject')
                    ->label(__('billing.reject'))
                    ->color('danger')
                    ->icon(Heroicon::OutlinedXMark)
                    ->visible(fn (SubscriptionRequest $record): bool => $record->status === SubscriptionRequestStatus::Pending)
                    ->schema([
                        TextInput::make('reason')->label(__('billing.reason'))->required()->maxLength(255),
                    ])
                    ->action(function (SubscriptionRequest $record, array $data): void {
                        if (app(RejectSubscriptionRequest::class)->handle($record, $data['reason'])) {
                            Notification::make()->title(__('billing.rejected'))->success()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptionRequests::route('/'),
        ];
    }
}
