<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Enums\AttendanceStatus;
use App\Models\Session;
use App\Models\TeachingGroup;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AttendancesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendances';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('session.starts_at')
                    ->label('Session date')
                    ->date(),
                TextColumn::make('session.starts_at')
                    ->label('Start time')
                    ->time(),
                TextColumn::make('session.teachingGroup.name')
                    ->label('Teaching group'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (AttendanceStatus $state): string => $state->label()),
                IconColumn::make('chargeable')
                    ->boolean(),
                TextColumn::make('recorded_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        AttendanceStatus::Present->value => AttendanceStatus::Present->label(),
                        AttendanceStatus::Late->value => AttendanceStatus::Late->label(),
                        AttendanceStatus::Absent->value => AttendanceStatus::Absent->label(),
                        AttendanceStatus::Excused->value => AttendanceStatus::Excused->label(),
                    ]),
                SelectFilter::make('teaching_group')
                    ->label('Teaching group')
                    ->options(fn (): array => TeachingGroup::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        fn (Builder $query): Builder => $query->whereHas(
                            'enrollment',
                            fn (Builder $enrollmentQuery): Builder => $enrollmentQuery
                                ->where('teaching_group_id', $data['value']),
                        ),
                    )),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query
                ->orderBy(
                    Session::query()
                        ->select('starts_at')
                        ->whereColumn('class_sessions.id', 'attendances.session_id'),
                    'desc',
                )
                ->orderByDesc('attendances.id'));
    }
}
