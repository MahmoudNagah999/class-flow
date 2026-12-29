<?php

namespace App\Filament\Resources\Charges\Tables;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Support\Currency;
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
                TextColumn::make('student.name')->label(__('app.fields.student'))->searchable(),
                TextColumn::make('charge_type')
                    ->label(__('app.fields.charge_type'))
                    ->badge()
                    ->formatStateUsing(fn (ChargeType $state): string => $state->label()),
                TextColumn::make('amount')
                    ->label(__('app.fields.amount'))
                    ->formatStateUsing(fn (mixed $state): ?string => Currency::format($state))
                    ->sortable(),
                TextColumn::make('billing_period')->label(__('app.fields.billing_period'))->searchable(),
                TextColumn::make('due_date')->label(__('app.fields.due_date'))->date()->sortable(),
                TextColumn::make('status')
                    ->label(__('app.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (ChargeStatus $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('created_at')->label(__('app.fields.created_at'))->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('app.fields.status'))
                    ->options([
                        ChargeStatus::Valid->value => ChargeStatus::Valid->label(),
                        ChargeStatus::Cancelled->value => ChargeStatus::Cancelled->label(),
                        ChargeStatus::Void->value => ChargeStatus::Void->label(),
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
