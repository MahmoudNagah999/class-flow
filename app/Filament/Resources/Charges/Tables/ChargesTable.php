<?php

namespace App\Filament\Resources\Charges\Tables;

use App\Enums\ChargeStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ChargesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.name')->label('Student')->searchable(),
                TextColumn::make('charge_type')->badge(),
                TextColumn::make('amount')->money('USD')->sortable(),
                TextColumn::make('billing_period')->searchable(),
                TextColumn::make('due_date')->date()->sortable(),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        ChargeStatus::Valid->value => 'Valid',
                        ChargeStatus::Cancelled->value => 'Cancelled',
                        ChargeStatus::Void->value => 'Void',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
