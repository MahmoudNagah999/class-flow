<?php

namespace App\Filament\Resources\Students\Schemas;

use App\Enums\StudentStatus;
use Filament\Forms\Components\Select;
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
