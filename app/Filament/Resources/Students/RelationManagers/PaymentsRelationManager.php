<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Actions\RecordPayment;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Student;
use App\Support\Currency;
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
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('amount')
                ->label(__('app.fields.amount'))
                ->required()
                ->numeric()
                ->minValue(0.01)
                ->prefix(fn (): string => Currency::symbol()),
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

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('app.models.payment.singular'))
            ->pluralModelLabel(__('app.models.payment.plural'))
            ->recordTitleAttribute('amount')
            ->columns([
                TextColumn::make('amount')
                    ->label(__('app.fields.amount'))
                    ->formatStateUsing(fn (mixed $state): ?string => Currency::format($state))
                    ->sortable(),
                TextColumn::make('payment_method')
                    ->label(__('app.fields.payment_method'))
                    ->badge()
                    ->formatStateUsing(fn (PaymentMethod $state): string => $state->label()),
                TextColumn::make('reference')->label(__('app.fields.reference')),
                TextColumn::make('received_at')
                    ->label(__('app.fields.received_at'))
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
                TextColumn::make('status')
                    ->label(__('app.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state): string => $state->label())
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data, RelationManager $livewire): Payment {
                        $student = $livewire->getOwnerRecord();

                        if (! $student instanceof Student) {
                            throw new InvalidArgumentException(__('app.messages.errors.payments_only_for_student'));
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

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('app.relations.payments');
    }
}
