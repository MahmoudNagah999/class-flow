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
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (MaterialType $state): string => $state === MaterialType::File ? 'File' : 'External link')
                    ->sortable(),
                TextColumn::make('uploader.name')
                    ->label('Uploaded by')
                    ->toggleable(),
                IconColumn::make('is_archived')
                    ->boolean()
                    ->label('Archived')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_archived')
                    ->label('Archived')
                    ->trueLabel('Archived')
                    ->falseLabel('Not archived'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('download')
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn ($record): ?string => $record->type === MaterialType::File
                        ? route('materials.download', $record)
                        : null)
                    ->openUrlInNewTab()
                    ->visible(fn ($record): bool => $record->type === MaterialType::File),
                Action::make('open')
                    ->label('Open')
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
