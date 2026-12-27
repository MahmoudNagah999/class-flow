<?php

namespace App\Filament\Resources\Schedules\Tables;

use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Filament\Resources\Schedules\Actions\GenerateSessionsAction;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SchedulesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('teachingGroup.name')
                    ->label(__('app.fields.teaching_group'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->label(__('app.fields.name'))
                    ->searchable(),
                TextColumn::make('recurrence')
                    ->label(__('app.fields.recurrence'))
                    ->badge()
                    ->formatStateUsing(fn (ScheduleRecurrence $state): string => $state->label()),
                TextColumn::make('starts_on')
                    ->label(__('app.fields.starts_on'))
                    ->date()
                    ->sortable(),
                TextColumn::make('weekdays')
                    ->label(__('app.fields.weekdays'))
                    ->state(fn (Schedule $record): string => collect($record->weekdays ?? [])
                        ->map(fn (int|string $day): string => self::weekdayLabel((int) $day))
                        ->join(', ')),
                TextColumn::make('start_time')
                    ->label(__('app.fields.start_time'))
                    ->time('H:i'),
                TextColumn::make('end_time')
                    ->label(__('app.fields.end_time'))
                    ->time('H:i'),
                TextColumn::make('ends_on')
                    ->label(__('app.fields.ends_on'))
                    ->date('Y-m-d')
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('app.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (ScheduleStatus $state): string => $state->label()),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                GenerateSessionsAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function weekdayLabel(int $day): string
    {
        if ($day < 0 || $day > 6) {
            return (string) $day;
        }

        return CarbonImmutable::parse('2024-01-07')
            ->addDays($day)
            ->translatedFormat('l');
    }
}
