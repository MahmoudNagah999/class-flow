<?php

namespace App\Filament\Resources\Attendances\Schemas;

use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Session;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class AttendanceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('session_id')
                    ->label(__('app.fields.session_id'))
                    ->relationship('session', 'id')
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('enrollment_id', null))
                    ->required(),
                Select::make('enrollment_id')
                    ->label(__('app.fields.enrollment_id'))
                    ->relationship(
                        name: 'enrollment',
                        titleAttribute: 'id',
                        modifyQueryUsing: function (Builder $query, Get $get, ?Attendance $record): Builder {
                            $session = Session::query()->find($get('session_id'));

                            return $query
                                ->with('student')
                                ->where(function (Builder $query) use ($get, $record, $session): void {
                                    if ($session === null) {
                                        $query->whereRaw('1 = 0');
                                    } else {
                                        $query->where('teaching_group_id', $session->teaching_group_id)
                                            ->where('status', EnrollmentStatus::Active->value);
                                    }

                                    if (
                                        $record?->enrollment_id !== null
                                        && (string) $record->session_id === (string) $get('session_id')
                                    ) {
                                        $query->orWhereKey($record->enrollment_id);
                                    }
                                });
                        },
                    )
                    ->getOptionLabelFromRecordUsing(fn (Enrollment $record): string => $record->student->name)
                    ->required(),
                Select::make('status')
                    ->label(__('app.fields.status'))
                    ->required()
                    ->options([
                        AttendanceStatus::Present->value => AttendanceStatus::Present->label(),
                        AttendanceStatus::Late->value => AttendanceStatus::Late->label(),
                        AttendanceStatus::Absent->value => AttendanceStatus::Absent->label(),
                        AttendanceStatus::Excused->value => AttendanceStatus::Excused->label(),
                    ]),
                DateTimePicker::make('recorded_at')
                    ->label(__('app.fields.recorded_at'))
                    ->seconds(false),
            ]);
    }
}
