<?php

namespace App\Filament\Resources\Schedules\Tables;

use App\Filament\Resources\Schedules\Actions\GenerateSessionsAction;
use App\Models\Schedule;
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
                    ->label('Teaching group')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('recurrence')
                    ->badge(),
                TextColumn::make('starts_on')
                    ->date()
                    ->sortable(),
                TextColumn::make('weekdays')
                    ->state(fn (Schedule $record): string => collect($record->weekdays ?? [])
                        ->map(fn (int|string $day): string => match ((int) $day) {
                            0 => 'Sunday',
                            1 => 'Monday',
                            2 => 'Tuesday',
                            3 => 'Wednesday',
                            4 => 'Thursday',
                            5 => 'Friday',
                            6 => 'Saturday',
                            default => (string) $day,
                        })
                        ->join(', ')),
                TextColumn::make('start_time')
                    ->time('H:i'),
                TextColumn::make('end_time')
                    ->time('H:i'),
                TextColumn::make('ends_on')
                    ->date('Y-m-d')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge(),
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
}
