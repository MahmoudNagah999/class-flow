<?php

namespace App\Filament\Platform\Resources\Teachers\Actions;

use App\Actions\ExtendSubscription;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class ExtendSubscriptionAction
{
    public static function make(): Action
    {
        return Action::make('extendSubscription')
            ->label(__('platform.extend_subscription'))
            ->icon(Heroicon::OutlinedCalendarDays)
            ->modalHeading(__('platform.extend_subscription'))
            ->modalSubmitActionLabel(__('platform.extend'))
            ->requiresConfirmation()
            ->visible(fn (User $record): bool => $record->subscription() !== null)
            ->schema([
                TextInput::make('days')
                    ->label(__('platform.days_to_add'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(3650)
                    ->required()
                    ->default(30),
            ])
            ->action(function (User $record, array $data): void {
                $subscription = $record->subscription();

                if ($subscription === null) {
                    Notification::make()
                        ->title(__('platform.no_subscription_found'))
                        ->body(__('platform.nothing_to_extend'))
                        ->danger()
                        ->send();

                    return;
                }

                $subscription = app(ExtendSubscription::class)->handle(
                    $subscription,
                    (int) ($data['days'] ?? 0),
                );

                Notification::make()
                    ->title(__('platform.subscription_extended'))
                    ->body(__('platform.ends_now', ['date' => $subscription->ends_at->toDateTimeString()]))
                    ->success()
                    ->send();
            });
    }
}
