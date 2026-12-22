<?php

namespace App\Filament\Resources\Schedules\Schemas;

use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Models\Schedule;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Utilities\Get;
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
                    ->default(ScheduleRecurrence::Weekly->value)
                    ->options([
                        ScheduleRecurrence::Daily->value => ScheduleRecurrence::Daily->label(),
                        ScheduleRecurrence::Weekly->value => ScheduleRecurrence::Weekly->label(),
                    ]),
                TextInput::make('interval')
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->required(),
                CheckboxList::make('weekdays')
                    ->required(fn (Get $get): bool => $get('recurrence') === ScheduleRecurrence::Weekly->value)
                    ->validationMessages([
                        'required' => 'Select at least one weekday for a weekly schedule.',
                    ])
                    ->rules([self::scheduleValidationRule('weekdays')])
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
                DatePicker::make('ends_on')
                    ->rules([self::scheduleValidationRule('ends_on')]),
                TimePicker::make('start_time')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('end_time')
                    ->seconds(false)
                    ->rules([self::scheduleValidationRule('end_time')]),
                Select::make('status')
                    ->required()
                    ->default(ScheduleStatus::Active->value)
                    ->options([
                        ScheduleStatus::Active->value => ScheduleStatus::Active->label(),
                        ScheduleStatus::Cancelled->value => ScheduleStatus::Cancelled->label(),
                    ]),
            ]);
    }

    private static function scheduleValidationRule(string $field): Closure
    {
        return fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $field): void {
            $schedule = new Schedule([
                'starts_on' => $get('starts_on'),
                'ends_on' => $get('ends_on'),
                'start_time' => $get('start_time'),
                'end_time' => $get('end_time'),
                'recurrence' => $get('recurrence'),
                'weekdays' => $get('weekdays'),
            ]);
            $error = $schedule->validationErrors()[$field] ?? null;

            if ($error !== null) {
                $fail($error);
            }
        };
    }
}
