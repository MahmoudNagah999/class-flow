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
            ->label(__('platform.deactivate'))
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('platform.deactivate_plan'))
            ->modalDescription(__('platform.deactivate_description'))
            ->modalSubmitActionLabel(__('platform.deactivate'))
            ->visible(fn (Plan $record): bool => $record->is_active)
            ->disabled(fn (Plan $record): bool => ! $record->is_active)
            ->action(function (Plan $record): void {
                $record->update(['is_active' => false]);

                Notification::make()
                    ->title(__('platform.plan_deactivated'))
                    ->body(__('platform.deactivated_body', ['name' => $record->display_name]))
                    ->success()
                    ->send();
            });
    }
}
