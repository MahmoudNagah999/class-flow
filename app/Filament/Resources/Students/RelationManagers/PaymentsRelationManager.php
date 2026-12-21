<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('amount')
                ->required()
                ->numeric()
                ->minValue(0.01),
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
            DateTimePicker::make('received_at')
                ->required()
                ->default(now()),
            TextInput::make('reference'),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('amount')
            ->columns([
                TextColumn::make('amount')->money('USD')->sortable(),
                TextColumn::make('payment_method')->badge(),
                TextColumn::make('reference'),
                TextColumn::make('received_at')->dateTime()->sortable(),
                TextColumn::make('status')->badge()->sortable(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make()]);
    }
}
