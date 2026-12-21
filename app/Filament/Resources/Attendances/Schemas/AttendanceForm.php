<?php

namespace App\Filament\Resources\Attendances\Schemas;

use App\Enums\AttendanceStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class AttendanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('session_id')
                    ->relationship('session', 'id')
                    ->required(),
                Select::make('enrollment_id')
                    ->relationship('enrollment', 'id')
                    ->required(),
                Select::make('status')
                    ->required()
                    ->options([
                        AttendanceStatus::Present->value => AttendanceStatus::Present->label(),
                        AttendanceStatus::Late->value => AttendanceStatus::Late->label(),
                        AttendanceStatus::Absent->value => AttendanceStatus::Absent->label(),
                        AttendanceStatus::Excused->value => AttendanceStatus::Excused->label(),
                    ]),
                DateTimePicker::make('recorded_at')
                    ->seconds(false),
            ]);
    }
}
