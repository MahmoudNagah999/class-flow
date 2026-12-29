<?php

namespace App\Filament\Resources\Students\RelationManagers;

use App\Actions\CancelEnrollment;
use App\Actions\EnrollStudent;
use App\Enums\BillingType;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Support\Currency;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('teaching_group_id')
                    ->label(__('app.fields.teaching_group'))
                    ->relationship('teachingGroup', 'name')
                    ->searchable()
                    ->required()
                    ->disabled(fn (?Enrollment $record): bool => $record !== null)
                    ->live()
                    ->afterStateUpdated(function (?string $state, Set $set): void {
                        $group = filled($state) ? TeachingGroup::query()->find($state) : null;

                        $set('billing_type', $group?->default_billing_type->value);
                        $set('agreed_price', $group?->default_price);
                    }),
                Select::make('billing_type')
                    ->label(__('app.fields.billing_type'))
                    ->required()
                    ->options([
                        BillingType::PerSession->value => BillingType::PerSession->label(),
                        BillingType::Monthly->value => BillingType::Monthly->label(),
                    ]),
                TextInput::make('agreed_price')
                    ->label(__('app.fields.agreed_price'))
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix(fn (): string => Currency::symbol()),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modelLabel(__('app.models.enrollment.singular'))
            ->pluralModelLabel(__('app.models.enrollment.plural'))
            ->recordTitleAttribute('agreed_price')
            ->columns([
                TextColumn::make('teachingGroup.name')
                    ->label(__('app.fields.teaching_group'))
                    ->searchable(),
                TextColumn::make('billing_type')
                    ->label(__('app.fields.billing_type'))
                    ->badge()
                    ->formatStateUsing(fn (BillingType $state): string => $state->label()),
                TextColumn::make('agreed_price')
                    ->label(__('app.fields.agreed_price'))
                    ->formatStateUsing(fn (mixed $state): ?string => Currency::format($state))
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('app.fields.status'))
                    ->badge()
                    ->formatStateUsing(fn (EnrollmentStatus $state): string => $state->label())
                    ->sortable(),
                TextColumn::make('enrolled_at')
                    ->label(__('app.fields.enrolled_at'))
                    ->dateTime(),
                TextColumn::make('cancelled_at')
                    ->label(__('app.fields.cancelled_at'))
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('app.fields.status'))
                    ->options([
                        EnrollmentStatus::Active->value => EnrollmentStatus::Active->label(),
                        EnrollmentStatus::Cancelled->value => EnrollmentStatus::Cancelled->label(),
                    ]),
            ])
            ->headerActions([
                CreateAction::make()
                    ->using(function (array $data, RelationManager $livewire): Enrollment {
                        $student = $livewire->getOwnerRecord();
                        $group = TeachingGroup::query()->find($data['teaching_group_id'] ?? null);

                        if (! $student instanceof Student || $group === null) {
                            throw ValidationException::withMessages([
                                $this->getActionErrorKey($livewire, 'teaching_group_id') => __('app.messages.validation.select_teaching_group'),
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
                                $this->getActionErrorKey($livewire, 'teaching_group_id') => $exception->getMessage(),
                            ]);
                        } catch (ValidationException $exception) {
                            $errors = [];

                            foreach ($exception->errors() as $field => $messages) {
                                $errors[$this->getActionErrorKey($livewire, $field)] = $messages;
                            }

                            throw ValidationException::withMessages($errors);
                        } catch (InvalidArgumentException $exception) {
                            throw ValidationException::withMessages([
                                $this->getActionErrorKey($livewire, 'teaching_group_id') => $exception->getMessage(),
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
                    ->label(__('app.actions.cancel_enrollment'))
                    ->requiresConfirmation()
                    ->visible(fn (Enrollment $record): bool => $record->status === EnrollmentStatus::Active)
                    ->action(fn (Enrollment $record): Enrollment => app(CancelEnrollment::class)->handle($record)),
            ]);
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('app.relations.enrollments');
    }

    private function getActionErrorKey(RelationManager $livewire, string $field): string
    {
        $schemaName = $livewire->getMountedActionSchemaName();
        $statePath = $schemaName === null ? null : $livewire->getSchema($schemaName)?->getStatePath();

        return filled($statePath) ? "{$statePath}.{$field}" : $field;
    }
}
