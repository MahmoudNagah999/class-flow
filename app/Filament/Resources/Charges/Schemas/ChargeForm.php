<?php

namespace App\Filament\Resources\Charges\Schemas;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ChargeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->required(),
                Select::make('charge_type')
                    ->required()
                    ->options([
                        ChargeType::Monthly->value => ChargeType::Monthly->label(),
                        ChargeType::PerSession->value => ChargeType::PerSession->label(),
                    ]),
                Select::make('status')
                    ->required()
                    ->default(ChargeStatus::Valid->value)
                    ->options([
                        ChargeStatus::Valid->value => 'Valid',
                        ChargeStatus::Cancelled->value => 'Cancelled',
                        ChargeStatus::Void->value => 'Void',
                    ]),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(0.01),
                TextInput::make('billing_period')
                    ->placeholder('2026-12'),
                DatePicker::make('due_date'),
                Textarea::make('description')
                    ->columnSpanFull(),
            ]);
    }
}
