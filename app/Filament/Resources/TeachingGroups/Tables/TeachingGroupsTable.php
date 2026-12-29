<?php

namespace App\Filament\Resources\TeachingGroups\Tables;

use App\Enums\GroupType;
use App\Models\AcademicLevel;
use App\Models\Grade;
use App\Support\Currency;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TeachingGroupsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('app.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make(app()->getLocale() === 'ar' ? 'subject.name_ar' : 'subject.name_en')
                    ->label(__('app.fields.subject'))
                    ->searchable()
                    ->toggleable(),
                TextColumn::make(app()->getLocale() === 'ar' ? 'grade.name_ar' : 'grade.name_en')
                    ->label(__('app.fields.grade'))
                    ->searchable()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

                        return $query
                            ->orderBy(
                                AcademicLevel::query()
                                    ->join('grades', 'grades.academic_level_id', '=', 'academic_levels.id')
                                    ->whereColumn('grades.id', 'teaching_groups.grade_id')
                                    ->select('academic_levels.sort_order')
                                    ->limit(1),
                                $direction,
                            )
                            ->orderBy(
                                Grade::query()
                                    ->whereColumn('grades.id', 'teaching_groups.grade_id')
                                    ->select('grades.sort_order')
                                    ->limit(1),
                                $direction,
                            );
                    })
                    ->toggleable(),
                TextColumn::make('group_type')
                    ->label(__('app.fields.group_type'))
                    ->badge()
                    ->formatStateUsing(fn (GroupType $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('default_price')
                    ->label(__('app.fields.default_price'))
                    ->formatStateUsing(fn (mixed $state): ?string => Currency::format($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('app.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): ?string => match ($state) {
                        'active' => __('app.options.teaching_group_status.active'),
                        'inactive' => __('app.options.teaching_group_status.inactive'),
                        default => $state,
                    })
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('group_type')
                    ->label(__('app.fields.group_type'))
                    ->options([
                        GroupType::Group->value => GroupType::Group->label(),
                        GroupType::Individual->value => GroupType::Individual->label(),
                    ]),
                SelectFilter::make('status')
                    ->label(__('app.fields.status'))
                    ->options([
                        'active' => __('app.options.teaching_group_status.active'),
                        'inactive' => __('app.options.teaching_group_status.inactive'),
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
