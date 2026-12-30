<?php

namespace App\Filament\Platform\Resources\Plans\Tables;

use App\Filament\Platform\Resources\Plans\Actions\DeactivatePlanAction;
use App\Models\Plan;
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
                    ->formatStateUsing(fn (Plan $record): string => $record->display_name)
                    ->label(__('platform.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price')
                    ->label(__('platform.price'))
                    ->formatStateUsing(fn (mixed $state): ?string => Currency::format($state, decimals: 0))
                    ->sortable(),
                TextColumn::make('duration_days')
                    ->label(__('platform.duration_days'))
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label(__('platform.active'))
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? __('platform.active') : __('platform.inactive'))
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
            ])
            ->filters([
                TernaryFilter::make('is_active')
                    ->label(__('platform.active')),
            ])
            ->recordActions([
                EditAction::make(),
                DeactivatePlanAction::make(),
            ]);
    }
}
