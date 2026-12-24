<?php

namespace App\Filament\Resources\Charges\Schemas;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Models\Charge;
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
                    ->required()
                    ->disabledOn('edit'),
                Select::make('charge_type')
                    ->required()
                    ->options([
                        ChargeType::Monthly->value => ChargeType::Monthly->label(),
                        ChargeType::PerSession->value => ChargeType::PerSession->label(),
                    ])
                    ->hiddenOn('create')
                    ->disabledOn('edit'),
                Select::make('status')
                    ->required()
                    ->default(ChargeStatus::Valid->value)
                    ->options([
                        ChargeStatus::Valid->value => 'Valid',
                        ChargeStatus::Cancelled->value => 'Cancelled',
                        ChargeStatus::Void->value => 'Void',
                    ])
                    ->hiddenOn('create'),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(0.01),
                TextInput::make('billing_period')
                    ->placeholder('2026-12')
                    ->required(fn (?Charge $record): bool => $record?->charge_type !== ChargeType::PerSession)
                    ->regex('/\A\d{4}-(0[1-9]|1[0-2])\z/'),
                DatePicker::make('due_date'),
                Textarea::make('description')
                    ->columnSpanFull(),
            ]);
    }
}
