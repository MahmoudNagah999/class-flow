<?php

namespace App\Filament\Platform\Resources\Grades\Tables;

use App\Models\Grade;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GradesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make(app()->getLocale() === 'ar' ? 'name_ar' : 'name_en')
                    ->label(__('app.fields.grade'))
                    ->searchable()
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        /** @var Builder<Grade> $query */
                        return $query->inSchoolOrder($direction);
                    }),
                TextColumn::make(app()->getLocale() === 'ar' ? 'academicLevel.name_ar' : 'academicLevel.name_en')
                    ->label(__('app.fields.academic_level'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('app.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort(function (Builder $query): Builder {
                /** @var Builder<Grade> $query */
                return $query->inSchoolOrder();
            })
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
