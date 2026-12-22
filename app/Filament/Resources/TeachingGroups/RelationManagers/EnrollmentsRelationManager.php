<?php

namespace App\Filament\Resources\TeachingGroups\RelationManagers;

use App\Actions\CancelEnrollment;
use App\Actions\EnrollStudent;
use App\Enums\BillingType;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TeachingGroup;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('student_id')
                    ->label('Student')
                    ->relationship('student', 'name')
                    ->searchable()
                    ->required()
                    ->disabled(fn (?Enrollment $record): bool => $record !== null),
                Select::make('billing_type')
                    ->default(function (): ?string {
                        $group = $this->getOwnerRecord();

                        return $group instanceof TeachingGroup ? $group->default_billing_type->value : null;
                    })
                    ->required()
                    ->options([
                        BillingType::PerSession->value => 'Per session',
                        BillingType::Monthly->value => 'Monthly',
                    ]),
                TextInput::make('agreed_price')
                    ->default(function () {
                        $group = $this->getOwnerRecord();

                        return $group instanceof TeachingGroup ? $group->default_price : null;
                    })
                    ->required()
                    ->numeric()
                    ->minValue(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('agreed_price')
            ->columns([
                TextColumn::make('student.name')
                    ->label('Student')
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
                CreateAction::make()
                    ->using(function (array $data, RelationManager $livewire): Enrollment {
                        $group = $livewire->getOwnerRecord();
                        $student = Student::query()->find($data['student_id'] ?? null);

                        if (! $group instanceof TeachingGroup || $student === null) {
                            throw ValidationException::withMessages([
                                $this->getActionErrorKey($livewire, 'student_id') => 'Select a student from this tenant.',
                            ]);
                        }

                        try {
                            return app(EnrollStudent::class)->handle(
                                $student,
                                $group,
                                $data['billing_type'] ?? null,
                                $data['agreed_price'] ?? null,
                            );
                        } catch (AuthorizationException $exception) {
                            throw ValidationException::withMessages([
                                $this->getActionErrorKey($livewire, 'student_id') => $exception->getMessage(),
                            ]);
                        } catch (ValidationException $exception) {
                            $errors = [];

                            foreach ($exception->errors() as $field => $messages) {
                                $errors[$this->getActionErrorKey($livewire, $field)] = $messages;
                            }

                            throw ValidationException::withMessages($errors);
                        } catch (InvalidArgumentException $exception) {
                            throw ValidationException::withMessages([
                                $this->getActionErrorKey($livewire, 'student_id') => $exception->getMessage(),
                            ]);
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->using(function (array $data, Enrollment $record): void {
                        $record->update([
                            'billing_type' => $data['billing_type'],
                            'agreed_price' => $data['agreed_price'],
                        ]);
                    }),
                Action::make('cancelEnrollment')
                    ->label('Cancel enrollment')
                    ->requiresConfirmation()
                    ->visible(fn (Enrollment $record): bool => $record->status === EnrollmentStatus::Active)
                    ->action(fn (Enrollment $record): Enrollment => app(CancelEnrollment::class)->handle($record)),
            ]);
    }

    private function getActionErrorKey(RelationManager $livewire, string $field): string
    {
        $schemaName = $livewire->getMountedActionSchemaName();
        $statePath = $schemaName === null ? null : $livewire->getSchema($schemaName)?->getStatePath();

        return filled($statePath) ? "{$statePath}.{$field}" : $field;
    }
}
