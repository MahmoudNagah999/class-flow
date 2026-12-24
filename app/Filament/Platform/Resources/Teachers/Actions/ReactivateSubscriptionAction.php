<?php

namespace App\Filament\Platform\Resources\Teachers\Actions;

use App\Actions\ReactivateSubscription;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class ReactivateSubscriptionAction
{
    public static function make(): Action
    {
        return Action::make('reactivateSubscription')
            ->label('Reactivate')
            ->icon(Heroicon::OutlinedPlayCircle)
            ->color('success')
            ->modalHeading('Reactivate subscription')
            ->modalDescription('The suspension is lifted and the workspace becomes available again.')
            ->modalSubmitActionLabel('Reactivate')
            ->requiresConfirmation()
            ->visible(function (User $record): bool {
                $subscription = $record->subscription();

                return $subscription !== null && $subscription->isSuspended();
            })
            ->action(function (User $record): void {
                $subscription = $record->subscription();

                if ($subscription === null) {
                    return;
                }

                app(ReactivateSubscription::class)->handle($subscription);

                Notification::make()
                    ->title('Subscription reactivated')
                    ->body('The suspension has been lifted.')
                    ->success()
                    ->send();
            });
    }
}
