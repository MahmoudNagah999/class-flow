<?php

namespace App\Filament\Platform\Resources\Plans\Actions;

use App\Models\Plan;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

class DeactivatePlanAction
{
    public static function make(): Action
    {
        return Action::make('deactivate')
            ->label('Deactivate')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Deactivate plan')
            ->modalDescription('Inactive plans can no longer be selected when recording a payment. Existing subscriptions keep their plan.')
            ->modalSubmitActionLabel('Deactivate')
            ->visible(fn (Plan $record): bool => $record->is_active)
            ->disabled(fn (Plan $record): bool => ! $record->is_active)
            ->action(function (Plan $record): void {
                $record->update(['is_active' => false]);

                Notification::make()
                    ->title('Plan deactivated')
                    ->body("{$record->name} can no longer be selected for new payments.")
                    ->success()
                    ->send();
            });
    }
}
