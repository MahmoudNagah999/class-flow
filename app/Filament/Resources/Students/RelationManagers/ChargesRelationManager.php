<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ChargesRelationManager extends RelationManager
{
    protected static string $relationship = 'charges';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('charge_type')
                ->required()
                ->options([
                    ChargeType::Monthly->value => 'Monthly',
                    ChargeType::PerSession->value => 'Per session',
                ]),
            TextInput::make('amount')
                ->required()
                ->numeric()
                ->minValue(0.01),
            TextInput::make('billing_period'),
            DatePicker::make('due_date'),
            Select::make('status')
                ->required()
                ->default(ChargeStatus::Valid->value)
                ->options([
                    ChargeStatus::Valid->value => 'Valid',
                    ChargeStatus::Cancelled->value => 'Cancelled',
                    ChargeStatus::Void->value => 'Void',
                ]),
            Textarea::make('description')->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('amount')
            ->columns([
                TextColumn::make('charge_type')->badge(),
                TextColumn::make('amount')->money('USD')->sortable(),
                TextColumn::make('billing_period'),
                TextColumn::make('due_date')->date(),
                TextColumn::make('status')->badge()->sortable(),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make()]);
    }
}
