<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Actions\RecordPayment;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Student;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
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
use InvalidArgumentException;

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
                ->options(PaymentMethod::options()),
            Select::make('status')
                ->required()
                ->default(PaymentStatus::Valid->value)
                ->options([
                    PaymentStatus::Valid->value => 'Valid',
                    PaymentStatus::Cancelled->value => 'Cancelled',
                    PaymentStatus::Void->value => 'Void',
                ])
                ->hiddenOn('create'),
            DateTimePicker::make('received_at')
                ->required()
                ->default(now())
                ->timezone(fn (): ?string => app(TenantContext::class)->current()?->timezone),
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
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data, RelationManager $livewire): Payment {
                        $student = $livewire->getOwnerRecord();

                        if (! $student instanceof Student) {
                            throw new InvalidArgumentException('Payments can only be created for a student.');
                        }

                        return app(RecordPayment::class)->handle(
                            student: $student,
                            amount: $data['amount'],
                            paymentMethod: $data['payment_method'] ?? PaymentMethod::Cash,
                            receivedAt: $data['received_at'] ?? null,
                            reference: $data['reference'] ?? null,
                            notes: $data['notes'] ?? null,
                        );
                    }),
            ])
            ->recordActions([EditAction::make()]);
    }
}
