<?php

namespace App\Filament\Platform\Resources\Plans\Schemas;

use App\Support\Currency;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class PlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('platform.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('price')
                    ->label(__('platform.price'))
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->prefix(fn (): string => Currency::symbol()),
                TextInput::make('duration_days')
                    ->label(__('platform.duration_days'))
                    ->numeric()
                    ->integer()
                    ->required()
                    ->minValue(1)
                    ->maxValue(3650),
                Toggle::make('is_active')
                    ->label(__('platform.active'))
                    ->helperText(__('platform.inactive_helper'))
                    ->default(true),
            ])
            ->columns(2);
    }
}
