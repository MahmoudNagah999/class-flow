<?php

namespace App\Filament\Resources\Schedules\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;

class ScheduleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('teaching_group_id')
                    ->label('Teaching group')
                    ->relationship('teachingGroup', 'name')
                    ->required(),
                TextInput::make('name')
                    ->maxLength(255),
                Select::make('recurrence')
                    ->required()
                    ->default('weekly')
                    ->options([
                        'daily' => 'Daily',
                        'weekly' => 'Weekly',
                    ]),
                TextInput::make('interval')
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->required(),
                CheckboxList::make('weekdays')
                    ->options([
                        0 => 'Sunday',
                        1 => 'Monday',
                        2 => 'Tuesday',
                        3 => 'Wednesday',
                        4 => 'Thursday',
                        5 => 'Friday',
                        6 => 'Saturday',
                    ]),
                DatePicker::make('starts_on')
                    ->required(),
                DatePicker::make('ends_on'),
                TimePicker::make('start_time')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('end_time')
                    ->seconds(false),
                Select::make('status')
                    ->required()
                    ->default('active')
                    ->options([
                        'active' => 'Active',
                        'cancelled' => 'Cancelled',
                    ]),
            ]);
    }
}
