<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->required(),
                Select::make('payment_method')
                    ->required()
                    ->default(PaymentMethod::Cash->value)
                    ->options([
                        PaymentMethod::Cash->value => 'Cash',
                        PaymentMethod::BankTransfer->value => 'Bank transfer',
                        PaymentMethod::Card->value => 'Card',
                        PaymentMethod::MobileWallet->value => 'Mobile wallet',
                        PaymentMethod::Other->value => 'Other',
                    ]),
                Select::make('status')
                    ->required()
                    ->default(PaymentStatus::Valid->value)
                    ->options([
                        PaymentStatus::Valid->value => 'Valid',
                        PaymentStatus::Cancelled->value => 'Cancelled',
                        PaymentStatus::Void->value => 'Void',
                    ]),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->minValue(0.01),
                DateTimePicker::make('received_at')
                    ->required()
                    ->default(now()),
                TextInput::make('reference'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
