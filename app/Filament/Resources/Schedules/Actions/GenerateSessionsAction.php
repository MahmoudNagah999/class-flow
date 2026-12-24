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
            ->label('Generate sessions')
            ->schema([
                DatePicker::make('from')
                    ->label('From'),
                DatePicker::make('through')
                    ->label('Through'),
            ])
            ->disabled(fn (Schedule $record): bool => $record->status !== ScheduleStatus::Active)
            ->tooltip(fn (Schedule $record): ?string => $record->status !== ScheduleStatus::Active
                ? 'This schedule is inactive and cannot generate sessions.'
                : null)
            ->action(function (Schedule $record, array $data): void {
                if ($record->status !== ScheduleStatus::Active) {
                    Notification::make()
                        ->title('Sessions not generated')
                        ->body('This schedule is inactive and cannot generate sessions.')
                        ->warning()
                        ->send();

                    return;
                }

                $validationErrors = $record->validationErrors();

                if ($validationErrors !== []) {
                    Notification::make()
                        ->title('Sessions not generated')
                        ->body('This schedule is invalid: '.implode(' ', $validationErrors))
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
                    ->title('Session generation complete')
                    ->body("Created {$newlyCreatedCount} new sessions.")
                    ->success()
                    ->send();
            });
    }
}
