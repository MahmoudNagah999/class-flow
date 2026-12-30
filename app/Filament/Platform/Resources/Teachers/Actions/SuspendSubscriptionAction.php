<?php

namespace App\Filament\Platform\Resources\Teachers\Actions;

use App\Actions\SuspendSubscription;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class SuspendSubscriptionAction
{
    public static function make(): Action
    {
        return Action::make('suspendSubscription')
            ->label(__('platform.suspend'))
            ->icon(Heroicon::OutlinedPauseCircle)
            ->color('danger')
            ->modalHeading(__('platform.suspend_subscription'))
            ->modalDescription(__('platform.suspend_description'))
            ->modalSubmitActionLabel(__('platform.suspend'))
            ->requiresConfirmation()
            ->visible(function (User $record): bool {
                $subscription = $record->subscription();

                return $subscription !== null && ! $subscription->isSuspended();
            })
            ->action(function (User $record): void {
                $subscription = $record->subscription();

                if ($subscription === null) {
                    return;
                }

                app(SuspendSubscription::class)->handle($subscription);

                Notification::make()
                    ->title(__('platform.subscription_suspended'))
                    ->body(__('platform.suspended_body'))
                    ->success()
                    ->send();
            });
    }
}
