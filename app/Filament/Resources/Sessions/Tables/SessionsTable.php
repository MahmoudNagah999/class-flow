<?php

namespace App\Filament\Resources\Sessions\Tables;

use App\Actions\CancelSession;
use App\Enums\SessionStatus;
use App\Enums\SessionType;
use App\Filament\Resources\Sessions\Actions\MarkAttendanceAction;
use App\Models\Session;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SessionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('teachingGroup.name')
                    ->label(__('app.fields.teaching_group'))
                    ->sortable()
                    ->searchable(),
                TextColumn::make('starts_at')
                    ->label(__('app.fields.starts_at'))
                    ->dateTime()
                    ->formatStateUsing(function (TextColumn $column, CarbonInterface|string|null $state): ?string {
                        if ($state === null) {
                            return null;
                        }

                        return CarbonImmutable::parse($state)
                            ->setTimezone(app(TenantContext::class)->timezone())
                            ->translatedFormat($column->getTable()->getDefaultDateTimeDisplayFormat());
                    })
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label(__('app.fields.ends_at'))
                    ->dateTime()
                    ->formatStateUsing(function (TextColumn $column, CarbonInterface|string|null $state): ?string {
                        if ($state === null) {
                            return null;
                        }

                        return CarbonImmutable::parse($state)
                            ->setTimezone(app(TenantContext::class)->timezone())
                            ->translatedFormat($column->getTable()->getDefaultDateTimeDisplayFormat());
                    })
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('app.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (SessionType $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('app.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (SessionStatus $state): string => $state->label())
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('teaching_group_id')
                    ->label(__('app.fields.teaching_group'))
                    ->relationship('teachingGroup', 'name'),
                Filter::make('date_range')
                    ->label(__('app.filters.date_range'))
                    ->form([
                        DatePicker::make('from')
                            ->label(__('app.filters.from')),
                        DatePicker::make('until')
                            ->label(__('app.filters.until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $timezone = app(TenantContext::class)->timezone();

                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $query, string $from): Builder => $query->where(
                                    'starts_at',
                                    '>=',
                                    CarbonImmutable::parse($from, $timezone)->startOfDay()->utc(),
                                ),
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $query, string $until): Builder => $query->where(
                                    'starts_at',
                                    '<',
                                    CarbonImmutable::parse($until, $timezone)->addDay()->startOfDay()->utc(),
                                ),
                            );
                    }),
            ])
            ->recordActions([
                MarkAttendanceAction::make(),
                EditAction::make(),
                Action::make('cancel')
                    ->label(__('app.actions.cancel'))
                    ->requiresConfirmation()
                    ->visible(fn (Session $record): bool => $record->status === SessionStatus::Scheduled)
                    ->action(fn (Session $record): Session => app(CancelSession::class)->handle($record)),
            ]);
    }
}
