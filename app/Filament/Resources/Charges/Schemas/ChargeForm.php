<?php

namespace App\Filament\Resources\Charges\Schemas;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Models\Charge;
use App\Support\Currency;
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
                    ->label(__('app.fields.student_id'))
                    ->relationship('student', 'name')
                    ->searchable()
                    ->required()
                    ->disabledOn('edit'),
                Select::make('charge_type')
                    ->label(__('app.fields.charge_type'))
                    ->required()
                    ->options([
                        ChargeType::Monthly->value => ChargeType::Monthly->label(),
                        ChargeType::PerSession->value => ChargeType::PerSession->label(),
                    ])
                    ->hiddenOn('create')
                    ->disabledOn('edit'),
                Select::make('status')
                    ->label(__('app.fields.status'))
                    ->required()
                    ->default(ChargeStatus::Valid->value)
                    ->options([
                        ChargeStatus::Valid->value => ChargeStatus::Valid->label(),
                        ChargeStatus::Cancelled->value => ChargeStatus::Cancelled->label(),
                        ChargeStatus::Void->value => ChargeStatus::Void->label(),
                    ])
                    ->hiddenOn('create'),
                TextInput::make('amount')
                    ->label(__('app.fields.amount'))
                    ->required()
                    ->numeric()
                    ->minValue(0.01)
                    ->prefix(fn (): string => Currency::symbol()),
                TextInput::make('billing_period')
                    ->label(__('app.fields.billing_period'))
                    ->placeholder('2026-12')
                    ->required(fn (?Charge $record): bool => $record?->charge_type !== ChargeType::PerSession)
                    ->regex('/\A\d{4}-(0[1-9]|1[0-2])\z/'),
                DatePicker::make('due_date')
                    ->label(__('app.fields.due_date')),
                Textarea::make('description')
                    ->label(__('app.fields.description'))
                    ->columnSpanFull(),
            ]);
    }
}
