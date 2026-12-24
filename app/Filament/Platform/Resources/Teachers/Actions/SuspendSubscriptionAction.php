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
            ->label('Suspend')
            ->icon(Heroicon::OutlinedPauseCircle)
            ->color('danger')
            ->modalHeading('Suspend subscription')
            ->modalDescription('The teacher keeps their data but cannot use the workspace until the subscription is reactivated.')
            ->modalSubmitActionLabel('Suspend')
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
                    ->title('Subscription suspended')
                    ->body('The workspace is suspended until the subscription is reactivated.')
                    ->success()
                    ->send();
            });
    }
}
