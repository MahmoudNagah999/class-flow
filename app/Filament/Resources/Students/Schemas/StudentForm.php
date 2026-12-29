<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Enums\StudentStatus;
use App\Models\Student;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class StudentForm
{
    /**
     * @return array<int, TextInput>
     */
    public static function createOptionSchema(): array
    {
        return [
            TextInput::make('name')
                ->label(__('app.fields.name'))
                ->required()
                ->maxLength(255),
            TextInput::make('phone')
                ->label(__('app.fields.phone'))
                ->tel()
                ->maxLength(255),
            TextInput::make('email')
                ->label(__('app.fields.email'))
                ->email()
                ->maxLength(255),
            TextInput::make('parent_name')
                ->label(__('app.fields.parent_name'))
                ->maxLength(255),
            TextInput::make('parent_phone')
                ->label(__('app.fields.parent_phone'))
                ->tel()
                ->maxLength(255),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function createFromOption(array $data): Student
    {
        // tenant_id is intentionally never read from the form data. The BelongsToTenant
        // creating hook assigns it from the current tenant context.
        return Student::query()->create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'parent_name' => $data['parent_name'] ?? null,
            'parent_phone' => $data['parent_phone'] ?? null,
            'status' => StudentStatus::Active,
        ]);
    }

    public static function configureCreateOption(Select $select): Select
    {
        return $select
            ->actionSchemaModel(Student::class)
            ->createOptionForm(self::createOptionSchema())
            ->createOptionUsing(fn (array $data): int => (int) self::createFromOption($data)->getKey())
            ->createOptionAction(fn (Action $action): Action => $action->label(__('app.actions.create_student')))
            ->createOptionModalHeading(__('app.actions.create_student'));
    }

    public static function studentOptionLabel(Student $student): string
    {
        if (blank($student->phone)) {
            return $student->name;
        }

        return __('app.messages.labels.student_option', [
            'name' => $student->name,
            'phone' => $student->phone,
        ]);
    }

    /**
     * @return array<int, string>
     */
    public static function searchActiveStudentOptions(?string $search = null): array
    {
        return Student::query()
            ->where('status', StudentStatus::Active)
            ->when(filled($search), function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(50)
            ->get()
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => self::studentOptionLabel($student),
            ])
            ->all();
    }

    /**
     * @param  array<int, int|string>  $values
     * @return array<int, string>
     */
    public static function activeStudentOptionLabels(array $values): array
    {
        $values = array_values(array_filter(
            $values,
            static fn (mixed $value): bool => filled($value),
        ));

        if ($values === []) {
            return [];
        }

        return Student::query()
            ->whereKey($values)
            ->where('status', StudentStatus::Active)
            ->get()
            ->mapWithKeys(static fn (Student $student): array => [
                (int) $student->getKey() => self::studentOptionLabel($student),
            ])
            ->all();
    }

    public static function activeStudentOptionLabel(mixed $value): ?string
    {
        if (blank($value)) {
            return null;
        }

        $student = Student::query()
            ->whereKey($value)
            ->where('status', StudentStatus::Active)
            ->first();

        return $student === null ? null : self::studentOptionLabel($student);
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('app.sections.student_information'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('app.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Select::make('status')
                            ->label(__('app.fields.status'))
                            ->required()
                            ->default(StudentStatus::Active->value)
                            ->options([
                                StudentStatus::Active->value => StudentStatus::Active->label(),
                                StudentStatus::Inactive->value => StudentStatus::Inactive->label(),
                                StudentStatus::Left->value => StudentStatus::Left->label(),
                                StudentStatus::Transferred->value => StudentStatus::Transferred->label(),
                                StudentStatus::Graduated->value => StudentStatus::Graduated->label(),
                            ]),
                        TextInput::make('email')
                            ->label(__('app.fields.email'))
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label(__('app.fields.phone'))
                            ->tel()
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Section::make(__('app.sections.parent_or_guardian'))
                    ->schema([
                        TextInput::make('parent_name')
                            ->label(__('app.fields.parent_name'))
                            ->maxLength(255),
                        TextInput::make('parent_relationship')
                            ->label(__('app.fields.parent_relationship'))
                            ->maxLength(255),
                        TextInput::make('parent_phone')
                            ->label(__('app.fields.parent_phone'))
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('parent_email')
                            ->label(__('app.fields.parent_email'))
                            ->email()
                            ->maxLength(255),
                    ])
                    ->columns(2),
            ]);
    }
}
