<?php

namespace App\Filament\Resources\TeachingGroups\RelationManagers;

use App\Enums\BillingType;
use App\Enums\EnrollmentStatus;
use App\Models\Student;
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
                Select::make('student_id')
                    ->label('Student')
                    ->relationship('student', 'first_name')
                    ->getOptionLabelFromRecordUsing(fn (Student $record): string => trim("{$record->first_name} {$record->last_name}"))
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
                TextColumn::make('student.first_name')
                    ->label('Student')
                    ->formatStateUsing(fn ($record): string => trim("{$record->student?->first_name} {$record->student?->last_name}"))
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
