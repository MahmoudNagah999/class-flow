<?php

namespace App\Filament\Platform\Resources\Plans\Schemas;

use App\Support\Currency;
use Filament\Forms\Components\Textarea;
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
                    ->label(__('platform.name_ar'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('name_en')
                    ->label(__('platform.name_en'))
                    ->maxLength(255),
                Textarea::make('description')
                    ->label(__('platform.description'))
                    ->rows(3)
                    ->maxLength(500)
                    ->columnSpanFull(),
                Textarea::make('description_en')
                    ->label(__('platform.description_en'))
                    ->rows(3)
                    ->maxLength(500)
                    ->columnSpanFull(),
                TextInput::make('price')
                    ->label(__('platform.price'))
                    ->numeric()
                    // Whole pounds only: prices are shown without decimals.
                    ->rule('multiple_of:1')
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
