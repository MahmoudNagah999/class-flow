<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Enums\BillingType;
use App\Enums\EnrollmentStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('teaching_group_id')
                    ->label('Teaching group')
                    ->relationship('teachingGroup', 'name')
                    ->searchable()
                    ->required(),
                Select::make('billing_type')
                    ->required()
                    ->options([
                        BillingType::PerSession->value => 'Per session',
                        BillingType::Monthly->value => 'Monthly',
                    ]),
                TextInput::make('agreed_price')
                    ->required()
                    ->numeric()
                    ->minValue(0),
                Select::make('status')
                    ->required()
                    ->default(EnrollmentStatus::Active->value)
                    ->options([
                        EnrollmentStatus::Active->value => 'Active',
                        EnrollmentStatus::Cancelled->value => 'Cancelled',
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('agreed_price')
            ->columns([
                TextColumn::make('teachingGroup.name')
                    ->label('Teaching group')
                    ->searchable(),
                TextColumn::make('billing_type')
                    ->badge(),
                TextColumn::make('agreed_price')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('enrolled_at')
                    ->dateTime(),
                TextColumn::make('cancelled_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        EnrollmentStatus::Active->value => 'Active',
                        EnrollmentStatus::Cancelled->value => 'Cancelled',
                    ]),
            ])
            ->headerActions([
                CreateAction::make(),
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
