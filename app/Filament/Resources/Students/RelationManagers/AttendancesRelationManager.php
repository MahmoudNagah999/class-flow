<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Enums\AttendanceStatus;
use App\Models\Session;
use App\Models\TeachingGroup;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AttendancesRelationManager extends RelationManager
{
    protected static string $relationship = 'attendances';

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('app.models.attendance.singular'))
            ->pluralModelLabel(__('app.models.attendance.plural'))
            ->columns([
                TextColumn::make('session.starts_at')
                    ->label(__('app.fields.session_date'))
                    ->date()
                    ->formatStateUsing(function (TextColumn $column, CarbonInterface|string|null $state): ?string {
                        if ($state === null) {
                            return null;
                        }

                        return CarbonImmutable::parse($state)
                            ->setTimezone(app(TenantContext::class)->timezone())
                            ->translatedFormat($column->getTable()->getDefaultDateDisplayFormat());
                    }),
                TextColumn::make('session.starts_at')
                    ->label(__('app.fields.start_time'))
                    ->time()
                    ->formatStateUsing(function (TextColumn $column, CarbonInterface|string|null $state): ?string {
                        if ($state === null) {
                            return null;
                        }

                        return CarbonImmutable::parse($state)
                            ->setTimezone(app(TenantContext::class)->timezone())
                            ->translatedFormat($column->getTable()->getDefaultTimeDisplayFormat());
                    }),
                TextColumn::make('session.teachingGroup.name')
                    ->label(__('app.fields.teaching_group')),
                TextColumn::make('status')
                    ->label(__('app.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (AttendanceStatus $state): string => $state->label()),
                IconColumn::make('chargeable')
                    ->label(__('app.fields.chargeable'))
                    ->boolean(),
                TextColumn::make('recorded_at')
                    ->label(__('app.fields.recorded_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('app.fields.status'))
                    ->options([
                        AttendanceStatus::Present->value => AttendanceStatus::Present->label(),
                        AttendanceStatus::Late->value => AttendanceStatus::Late->label(),
                        AttendanceStatus::Absent->value => AttendanceStatus::Absent->label(),
                        AttendanceStatus::Excused->value => AttendanceStatus::Excused->label(),
                    ]),
                SelectFilter::make('teaching_group')
                    ->label(__('app.fields.teaching_group'))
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

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('app.relations.attendances');
    }
}
