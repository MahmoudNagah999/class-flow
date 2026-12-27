<?php

namespace App\Filament\Resources\Materials\Tables;

use App\Enums\MaterialType;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class MaterialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label(__('app.fields.title'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('app.fields.type'))
                    ->badge()
                    ->formatStateUsing(fn (MaterialType $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('uploader.name')
                    ->label(__('app.fields.uploaded_by'))
                    ->toggleable(),
                IconColumn::make('is_archived')
                    ->boolean()
                    ->label(__('app.fields.is_archived'))
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('app.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_archived')
                    ->label(__('app.filters.archived'))
                    ->trueLabel(__('app.filters.archived'))
                    ->falseLabel(__('app.filters.not_archived')),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('download')
                    ->label(__('app.actions.download'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn ($record): ?string => $record->type === MaterialType::File
                        ? route('materials.download', $record)
                        : null)
                    ->openUrlInNewTab()
                    ->visible(fn ($record): bool => $record->type === MaterialType::File),
                Action::make('open')
                    ->label(__('app.actions.open'))
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn ($record): ?string => $record->type === MaterialType::Link
                        ? $record->external_url
                        : null)
                    ->openUrlInNewTab()
                    ->visible(fn ($record): bool => $record->type === MaterialType::Link),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
