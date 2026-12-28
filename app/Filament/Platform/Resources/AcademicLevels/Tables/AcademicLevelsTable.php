<?php

namespace App\Filament\Platform\Resources\AcademicLevels\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AcademicLevelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make(app()->getLocale() === 'ar' ? 'name_ar' : 'name_en')
                    ->label(__('app.fields.academic_level'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('grades_count')
                    ->counts('grades')
                    ->label(__('app.models.grade.plural'))
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->label(__('app.fields.sort_order'))
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('app.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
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
