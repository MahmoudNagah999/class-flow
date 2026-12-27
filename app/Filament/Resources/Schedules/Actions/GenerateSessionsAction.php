<?php

namespace App\Filament\Resources\Schedules\Actions;

use App\Actions\GenerateSessions;
use App\Enums\ScheduleStatus;
use App\Models\Schedule;
use App\Models\Session;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;

class GenerateSessionsAction
{
    public static function make(): Action
    {
        return Action::make('generateSessions')
            ->label(__('app.actions.generate_sessions'))
            ->schema([
                DatePicker::make('from')
                    ->label(__('app.filters.from')),
                DatePicker::make('through')
                    ->label(__('app.filters.through')),
            ])
            ->disabled(fn (Schedule $record): bool => $record->status !== ScheduleStatus::Active)
            ->tooltip(fn (Schedule $record): ?string => $record->status !== ScheduleStatus::Active
                ? __('app.messages.notifications.schedule_inactive')
                : null)
            ->action(function (Schedule $record, array $data): void {
                if ($record->status !== ScheduleStatus::Active) {
                    Notification::make()
                        ->title(__('app.messages.notifications.sessions_not_generated_title'))
                        ->body(__('app.messages.notifications.schedule_inactive'))
                        ->warning()
                        ->send();

                    return;
                }

                $validationErrors = $record->validationErrors();

                if ($validationErrors !== []) {
                    Notification::make()
                        ->title(__('app.messages.notifications.sessions_not_generated_title'))
                        ->body(__('app.messages.notifications.schedule_invalid', [
                            'errors' => implode(' ', $validationErrors),
                        ]))
                        ->danger()
                        ->send();

                    return;
                }

                $timezone = $record->tenant->timezone;

                $from = filled($data['from'] ?? null)
                    ? CarbonImmutable::parse($data['from'], $timezone)
                    : null;
                $through = filled($data['through'] ?? null)
                    ? CarbonImmutable::parse($data['through'], $timezone)
                    : null;

                $sessions = app(GenerateSessions::class)->handle($record, $from, $through);
                $newlyCreatedCount = $sessions
                    ->filter(fn (Session $session): bool => $session->wasRecentlyCreated)
                    ->count();

                Notification::make()
                    ->title(__('app.messages.notifications.session_generation_complete_title'))
                    ->body(__('app.messages.notifications.sessions_created', [
                        'count' => $newlyCreatedCount,
                    ]))
                    ->success()
                    ->send();
            });
    }
}
