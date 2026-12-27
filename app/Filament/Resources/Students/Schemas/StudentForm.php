<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Enums\StudentStatus;
use App\Models\Student;
use App\Tenancy\TenantContext;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StudentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('app.sections.student_information'))
                    ->schema([
                        TextInput::make('student_code')
                            ->label(__('app.fields.student_code'))
                            ->maxLength(255)
                            ->scopedUnique(
                                model: Student::class,
                                ignoreRecord: true,
                                modifyQueryUsing: function ($query): mixed {
                                    $tenant = app(TenantContext::class)->current();

                                    return $tenant === null
                                        ? $query->whereRaw('1 = 0')
                                        : $query->where('tenant_id', $tenant->getKey());
                                },
                            ),
                        TextInput::make('name')
                            ->label(__('app.fields.name'))
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('date_of_birth')
                            ->label(__('app.fields.date_of_birth'))
                            ->native(false),
                        Select::make('gender')
                            ->label(__('app.fields.gender'))
                            ->options([
                                'male' => __('app.options.gender.male'),
                                'female' => __('app.options.gender.female'),
                                'other' => __('app.options.gender.other'),
                            ]),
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
                    ])
                    ->columns(2),
                Section::make(__('app.sections.contact_information'))
                    ->schema([
                        TextInput::make('email')
                            ->label(__('app.fields.email'))
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->label(__('app.fields.phone'))
                            ->tel()
                            ->maxLength(255),
                        Textarea::make('address')
                            ->label(__('app.fields.address'))
                            ->columnSpanFull(),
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
                Textarea::make('notes')
                    ->label(__('app.fields.notes'))
                    ->rows(4),
            ]);
    }
}
