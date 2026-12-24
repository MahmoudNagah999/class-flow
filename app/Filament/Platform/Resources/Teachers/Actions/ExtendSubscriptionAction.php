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
            ->label('Extend subscription')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->modalHeading('Extend subscription')
            ->modalSubmitActionLabel('Extend')
            ->requiresConfirmation()
            ->visible(fn (User $record): bool => $record->subscription() !== null)
            ->schema([
                TextInput::make('days')
                    ->label('Days to add')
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
                        ->title('No subscription found')
                        ->body('This teacher has no workspace subscription to extend.')
                        ->danger()
                        ->send();

                    return;
                }

                $subscription = app(ExtendSubscription::class)->handle(
                    $subscription,
                    (int) ($data['days'] ?? 0),
                );

                Notification::make()
                    ->title('Subscription extended')
                    ->body('The subscription now ends at '.$subscription->ends_at->toDateTimeString().'.')
                    ->success()
                    ->send();
            });
    }
}
