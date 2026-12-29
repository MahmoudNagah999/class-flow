<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Actions\CreateMonthlyCharge;
use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Models\Charge;
use App\Models\Student;
use App\Support\Currency;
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
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

class ChargesRelationManager extends RelationManager
{
    protected static string $relationship = 'charges';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('charge_type')
                ->label(__('app.fields.charge_type'))
                ->required()
                ->options([
                    ChargeType::Monthly->value => ChargeType::Monthly->label(),
                    ChargeType::PerSession->value => ChargeType::PerSession->label(),
                ])
                ->hiddenOn('create')
                ->disabledOn('edit'),
            TextInput::make('amount')
                ->label(__('app.fields.amount'))
                ->required()
                ->numeric()
                ->minValue(0.01)
                ->prefix(fn (): string => Currency::symbol()),
            TextInput::make('billing_period')
                ->label(__('app.fields.billing_period'))
                ->required(fn (?Charge $record): bool => $record?->charge_type !== ChargeType::PerSession)
                ->regex('/\A\d{4}-(0[1-9]|1[0-2])\z/'),
            DatePicker::make('due_date')
                ->label(__('app.fields.due_date')),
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
            Textarea::make('description')
                ->label(__('app.fields.description'))
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('app.models.charge.singular'))
            ->pluralModelLabel(__('app.models.charge.plural'))
            ->recordTitleAttribute('amount')
            ->columns([
                TextColumn::make('charge_type')
                    ->label(__('app.fields.charge_type'))
                    ->badge()
                    ->formatStateUsing(fn (ChargeType $state): string => $state->label()),
                TextColumn::make('amount')
                    ->label(__('app.fields.amount'))
                    ->formatStateUsing(fn (mixed $state): ?string => Currency::format($state))
                    ->sortable(),
                TextColumn::make('billing_period')->label(__('app.fields.billing_period')),
                TextColumn::make('due_date')->label(__('app.fields.due_date'))->date(),
                TextColumn::make('status')
                    ->label(__('app.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (ChargeStatus $state): string => $state->label())
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data, RelationManager $livewire): Charge {
                        $student = $livewire->getOwnerRecord();

                        if (! $student instanceof Student) {
                            throw new InvalidArgumentException(__('app.messages.errors.charges_only_for_student'));
                        }

                        return app(CreateMonthlyCharge::class)->handle(
                            $student,
                            $data['amount'],
                            $data['billing_period'],
                            $data['due_date'] ?? null,
                            $data['description'] ?? null,
                        );
                    }),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('app.relations.charges');
    }
}
