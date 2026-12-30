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
            ->label(__('platform.reactivate'))
            ->icon(Heroicon::OutlinedPlayCircle)
            ->color('success')
            ->modalHeading(__('platform.reactivate_subscription'))
            ->modalDescription(__('platform.reactivate_description'))
            ->modalSubmitActionLabel(__('platform.reactivate'))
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
                    ->title(__('platform.subscription_reactivated'))
                    ->body(__('platform.suspension_lifted'))
                    ->success()
                    ->send();
            });
    }
}
