<?php

namespace App\Filament\Resources\Sessions\Actions;

use App\Actions\RecordAttendance;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\SessionStatus;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Session;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MarkAttendanceAction
{
    public static function make(): Action
    {
        return Action::make('markAttendance')
            ->label(__('app.actions.mark_attendance'))
            ->visible(fn (Session $record): bool => $record->status !== SessionStatus::Cancelled)
            ->schema(fn (Session $record): array => self::schema($record))
            ->fillForm(fn (Session $record): array => self::formState($record))
            ->action(function (Session $record, array $data): void {
                $markedCount = DB::transaction(function () use ($record, $data): ?int {
                    $session = Session::query()
                        ->lockForUpdate()
                        ->findOrFail($record->getKey());

                    if ($session->status === SessionStatus::Cancelled) {
                        return null;
                    }

                    $enrollments = self::eligibleEnrollments($session)
                        ->keyBy(fn (Enrollment $enrollment): string => (string) $enrollment->getKey());
                    $existingAttendances = Attendance::query()
                        ->where('session_id', $session->getKey())
                        ->get()
                        ->keyBy(fn (Attendance $attendance): string => (string) $attendance->enrollment_id);
                    $markedCount = 0;

                    foreach ($data['attendance'] ?? [] as $rowKey => $row) {
                        if (! is_array($row) || blank($row['status'] ?? null)) {
                            continue;
                        }

                        $field = "attendance.{$rowKey}.status";
                        $status = is_string($row['status'])
                            ? AttendanceStatus::tryFrom($row['status'])
                            : null;

                        if ($status === null) {
                            throw ValidationException::withMessages([
                                $field => __('app.messages.validation.choose_valid_attendance_status'),
                            ]);
                        }

                        $enrollmentId = $row['enrollment_id'] ?? null;
                        $enrollment = (is_int($enrollmentId) || is_string($enrollmentId))
                            ? $enrollments->get((string) $enrollmentId)
                            : null;

                        if ($enrollment === null) {
                            throw ValidationException::withMessages([
                                $field => __('app.messages.validation.student_not_eligible'),
                            ]);
                        }

                        $existingAttendance = $existingAttendances->get((string) $enrollment->getKey());
                        $rawRecordedAt = $existingAttendance?->getRawOriginal('recorded_at');
                        $recordedAt = $existingAttendance?->status === $status && is_string($rawRecordedAt)
                            ? $rawRecordedAt
                            : null;

                        app(RecordAttendance::class)->handle($session, $enrollment, $status, $recordedAt);
                        $markedCount++;
                    }

                    return $markedCount;
                });

                if ($markedCount === null) {
                    Notification::make()
                        ->title(__('app.messages.notifications.attendance_not_marked_title'))
                        ->body(__('app.messages.notifications.cancelled_session_attendance'))
                        ->danger()
                        ->send();

                    return;
                }

                if ($markedCount === 0) {
                    Notification::make()
                        ->title(__('app.messages.notifications.no_attendance_marked_title'))
                        ->body(__('app.messages.notifications.choose_at_least_one_status'))
                        ->warning()
                        ->send();

                    return;
                }

                $studentLabel = $markedCount === 1
                    ? __('app.messages.notifications.student')
                    : __('app.messages.notifications.students');

                Notification::make()
                    ->title(__('app.messages.notifications.attendance_saved_title'))
                    ->body(__('app.messages.notifications.attendance_recorded', [
                        'count' => $markedCount,
                        'students' => $studentLabel,
                    ]))
                    ->success()
                    ->send();
            });
    }

    /**
     * @return array<int, Placeholder|Repeater>
     */
    private static function schema(Session $session): array
    {
        $enrollments = self::eligibleEnrollments($session);
        $schema = [];

        if (! $enrollments->contains(
            fn (Enrollment $enrollment): bool => $enrollment->status === EnrollmentStatus::Active,
        )) {
            $schema[] = Placeholder::make('no_active_students')
                ->content(__('app.messages.placeholders.no_active_students'));
        }

        if ($enrollments->isNotEmpty()) {
            $schema[] = Repeater::make('attendance')
                ->label(__('app.models.student.plural'))
                ->schema([
                    Hidden::make('enrollment_id')
                        ->required(),
                    TextInput::make('student_name')
                        ->label(__('app.fields.student'))
                        ->disabled()
                        ->dehydrated(false),
                    Select::make('status')
                        ->label(__('app.fields.status'))
                        ->options(collect(AttendanceStatus::cases())
                            ->mapWithKeys(fn (AttendanceStatus $status): array => [
                                $status->value => $status->label(),
                            ])
                            ->all())
                        ->placeholder(__('app.messages.placeholders.not_marked'))
                        ->nullable(),
                ])
                ->addable(false)
                ->deletable(false)
                ->reorderable(false);
        }

        return $schema;
    }

    /**
     * @return array{attendance: list<array{enrollment_id: int|string, student_name: string, status: string|null}>}
     */
    private static function formState(Session $session): array
    {
        $enrollments = self::eligibleEnrollments($session);
        $attendances = Attendance::query()
            ->where('session_id', $session->getKey())
            ->get()
            ->keyBy('enrollment_id');

        return [
            'attendance' => $enrollments
                ->map(function (Enrollment $enrollment) use ($attendances): array {
                    $attendance = $attendances->get($enrollment->getKey());

                    return [
                        'enrollment_id' => $enrollment->getKey(),
                        'student_name' => $enrollment->student->name,
                        'status' => $attendance?->status?->value,
                    ];
                })
                ->all(),
        ];
    }

    /**
     * @return Collection<int, Enrollment>
     */
    private static function eligibleEnrollments(Session $session): Collection
    {
        return Enrollment::query()
            ->where('teaching_group_id', $session->teaching_group_id)
            ->where(function (Builder $query) use ($session): void {
                $query
                    ->where('status', EnrollmentStatus::Active)
                    ->orWhereIn(
                        'id',
                        Attendance::query()
                            ->select('enrollment_id')
                            ->where('session_id', $session->getKey()),
                    );
            })
            ->with('student')
            ->orderBy('id')
            ->get();
    }
}
