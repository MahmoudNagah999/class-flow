<?php

namespace App\Filament\Resources\Schedules\Schemas;

use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Models\Schedule;
use Carbon\CarbonImmutable;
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
                    ->label(__('app.fields.teaching_group'))
                    ->relationship('teachingGroup', 'name')
                    ->required(),
                TextInput::make('name')
                    ->label(__('app.fields.name'))
                    ->maxLength(255),
                Select::make('recurrence')
                    ->label(__('app.fields.recurrence'))
                    ->required()
                    ->default(ScheduleRecurrence::Weekly->value)
                    ->options([
                        ScheduleRecurrence::Daily->value => ScheduleRecurrence::Daily->label(),
                        ScheduleRecurrence::Weekly->value => ScheduleRecurrence::Weekly->label(),
                    ]),
                TextInput::make('interval')
                    ->label(__('app.fields.interval'))
                    ->numeric()
                    ->minValue(1)
                    ->default(1)
                    ->required(),
                CheckboxList::make('weekdays')
                    ->label(__('app.fields.weekdays'))
                    ->required(fn (Get $get): bool => $get('recurrence') === ScheduleRecurrence::Weekly->value)
                    ->validationMessages([
                        'required' => __('app.messages.validation.weekday_required'),
                    ])
                    ->rules([self::scheduleValidationRule('weekdays')])
                    ->options(self::weekdayOptions()),
                DatePicker::make('starts_on')
                    ->label(__('app.fields.starts_on'))
                    ->required(),
                DatePicker::make('ends_on')
                    ->label(__('app.fields.ends_on'))
                    ->rules([self::scheduleValidationRule('ends_on')]),
                TimePicker::make('start_time')
                    ->label(__('app.fields.start_time'))
                    ->seconds(false)
                    ->required(),
                TimePicker::make('end_time')
                    ->label(__('app.fields.end_time'))
                    ->seconds(false)
                    ->rules([self::scheduleValidationRule('end_time')]),
                Select::make('status')
                    ->label(__('app.fields.status'))
                    ->required()
                    ->default(ScheduleStatus::Active->value)
                    ->options([
                        ScheduleStatus::Active->value => ScheduleStatus::Active->label(),
                        ScheduleStatus::Cancelled->value => ScheduleStatus::Cancelled->label(),
                    ]),
            ]);
    }

    /**
     * @return array<int, string>
     */
    private static function weekdayOptions(): array
    {
        return collect(range(0, 6))
            ->mapWithKeys(fn (int $day): array => [
                $day => CarbonImmutable::parse('2024-01-07')->addDays($day)->translatedFormat('l'),
            ])
            ->all();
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
