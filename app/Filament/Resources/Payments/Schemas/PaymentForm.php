<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Support\Currency;
use App\Tenancy\TenantContext;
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
                    ->label(__('app.fields.student_id'))
                    ->relationship('student', 'name')
                    ->searchable()
                    ->required()
                    ->disabledOn('edit'),
                Select::make('payment_method')
                    ->label(__('app.fields.payment_method'))
                    ->required()
                    ->default(PaymentMethod::Cash->value)
                    ->options(PaymentMethod::options()),
                Select::make('status')
                    ->label(__('app.fields.status'))
                    ->required()
                    ->default(PaymentStatus::Valid->value)
                    ->options([
                        PaymentStatus::Valid->value => PaymentStatus::Valid->label(),
                        PaymentStatus::Cancelled->value => PaymentStatus::Cancelled->label(),
                        PaymentStatus::Void->value => PaymentStatus::Void->label(),
                    ])
                    ->hiddenOn('create'),
                TextInput::make('amount')
                    ->label(__('app.fields.amount'))
                    ->required()
                    ->numeric()
                    ->minValue(0.01)
                    ->prefix(fn (): string => Currency::symbol()),
                DateTimePicker::make('received_at')
                    ->label(__('app.fields.received_at'))
                    ->required()
                    ->default(now())
                    ->timezone(fn (): ?string => app(TenantContext::class)->current()?->timezone),
                TextInput::make('reference')
                    ->label(__('app.fields.reference')),
                Textarea::make('notes')
                    ->label(__('app.fields.notes'))
                    ->columnSpanFull(),
            ]);
    }
}
