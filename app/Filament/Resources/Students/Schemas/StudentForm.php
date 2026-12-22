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
                Section::make('Student information')
                    ->schema([
                        TextInput::make('student_code')
                            ->label('Student ID')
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
                            ->label('Name')
                            ->required()
                            ->maxLength(255),
                        DatePicker::make('date_of_birth')
                            ->native(false),
                        Select::make('gender')
                            ->options([
                                'male' => 'Male',
                                'female' => 'Female',
                                'other' => 'Other',
                            ]),
                        Select::make('status')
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
                Section::make('Contact information')
                    ->schema([
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('phone')
                            ->tel()
                            ->maxLength(255),
                        Textarea::make('address')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Parent or guardian')
                    ->schema([
                        TextInput::make('parent_name')
                            ->label('Parent / guardian name')
                            ->maxLength(255),
                        TextInput::make('parent_relationship')
                            ->label('Relationship')
                            ->maxLength(255),
                        TextInput::make('parent_phone')
                            ->label('Phone')
                            ->tel()
                            ->maxLength(255),
                        TextInput::make('parent_email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Textarea::make('notes')
                    ->rows(4),
            ]);
    }
}
