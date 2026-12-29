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
                    ->label('Name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('price')
                    ->label('Price')
                    ->numeric()
                    ->required()
                    ->minValue(0)
                    ->prefix(fn (): string => Currency::symbol()),
                TextInput::make('duration_days')
                    ->label('Duration (days)')
                    ->numeric()
                    ->integer()
                    ->required()
                    ->minValue(1)
                    ->maxValue(3650),
                Toggle::make('is_active')
                    ->label('Active')
                    ->helperText('Inactive plans cannot be selected when recording a payment.')
                    ->default(true),
            ])
            ->columns(2);
    }
}
