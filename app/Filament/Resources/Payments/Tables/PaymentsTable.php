<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\PaymentStatus;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('student.name')->label('Student')->searchable(),
                TextColumn::make('amount')->money('USD')->sortable(),
                TextColumn::make('payment_method')->badge(),
                TextColumn::make('reference')->searchable(),
                TextColumn::make('received_at')
                    ->dateTime()
                    ->formatStateUsing(function (TextColumn $column, CarbonInterface|string|null $state): ?string {
                        if ($state === null) {
                            return null;
                        }

                        return CarbonImmutable::parse($state)
                            ->setTimezone(app(TenantContext::class)->timezone())
                            ->translatedFormat($column->getTable()->getDefaultDateTimeDisplayFormat());
                    })
                    ->sortable(),
                TextColumn::make('status')->badge()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        PaymentStatus::Valid->value => 'Valid',
                        PaymentStatus::Cancelled->value => 'Cancelled',
                        PaymentStatus::Void->value => 'Void',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
