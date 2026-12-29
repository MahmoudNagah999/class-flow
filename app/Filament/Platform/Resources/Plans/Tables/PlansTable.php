<?php

namespace App\Filament\Platform\Resources\Plans\Tables;

use App\Filament\Platform\Resources\Plans\Actions\DeactivatePlanAction;
use App\Support\Currency;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class PlansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price')
                    ->formatStateUsing(fn (mixed $state): ?string => Currency::format($state))
                    ->sortable(),
                TextColumn::make('duration_days')
                    ->label('Duration (days)')
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Active')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Active' : 'Inactive')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label('Active'),
            ])
            ->recordActions([
                EditAction::make(),
                DeactivatePlanAction::make(),
            ]);
    }
}
