<?php

namespace App\Filament\Resources\Sessions\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;

class SessionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('teaching_group_id')
                    ->label('Teaching group')
                    ->relationship('teachingGroup', 'name')
                    ->required(),
                Select::make('schedule_id')
                    ->label('Schedule')
                    ->relationship('schedule', 'name'),
                DateTimePicker::make('starts_at')
                    ->seconds(false)
                    ->required(),
                DateTimePicker::make('ends_at')
                    ->seconds(false),
                Select::make('status')
                    ->required()
                    ->default('scheduled')
                    ->options([
                        'scheduled' => 'Scheduled',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ]),
            ]);
    }
}
