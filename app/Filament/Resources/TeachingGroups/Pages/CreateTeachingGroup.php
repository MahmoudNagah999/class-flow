<?php

namespace App\Filament\Resources\TeachingGroups\Pages;

use App\Actions\EnrollStudent;
use App\Enums\GroupType;
use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
use App\Enums\StudentStatus;
use App\Filament\Resources\TeachingGroups\TeachingGroupResource;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Tenancy\TenantContext;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class CreateTeachingGroup extends CreateRecord
{
    protected static string $resource = TeachingGroupResource::class;

    /**
     * @var array<int, int>
     */
    private array $selectedStudentIds = [];

    /**
     * @var array<int, array{weekday: int, start_time: string, end_time: string|null}>
     */
    private array $sessionTimes = [];

    private ?string $scheduleStartsOn = null;

    private ?string $scheduleEndsOn = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $studentIds = $this->normalizeStudentIds($data['students'] ?? []);
        unset($data['students']);

        $this->sessionTimes = $this->normalizeSessionTimes($data['session_times'] ?? []);
        $this->scheduleStartsOn = filled($data['starts_on'] ?? null)
            ? (string) $data['starts_on']
            : now(app(TenantContext::class)->timezone())->toDateString();
        $this->scheduleEndsOn = filled($data['ends_on'] ?? null) ? (string) $data['ends_on'] : null;

        unset($data['session_times'], $data['starts_on'], $data['ends_on']);

        $groupType = $data['group_type'] ?? null;
        $isIndividual = $groupType instanceof GroupType
            ? $groupType === GroupType::Individual
            : $groupType === GroupType::Individual->value;

        if ($isIndividual && count($studentIds) > 1) {
            throw ValidationException::withMessages([
                'data.students' => __('app.messages.validation.individual_group_single_student'),
            ]);
        }

        if ($studentIds !== []) {
            $activeStudentCount = Student::query()
                ->whereKey($studentIds)
                ->where('status', StudentStatus::Active)
                ->count();

            if ($activeStudentCount !== count($studentIds)) {
                throw ValidationException::withMessages([
                    'data.students' => __('app.messages.validation.select_active_student'),
                ]);
            }
        }

        $this->selectedStudentIds = $studentIds;

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            /** @var TeachingGroup $group */
            $group = parent::handleRecordCreation($data);

            $students = Student::query()
                ->whereKey($this->selectedStudentIds)
                ->where('status', StudentStatus::Active)
                ->get()
                ->keyBy(fn (Student $student): int => (int) $student->getKey());

            foreach ($this->selectedStudentIds as $studentId) {
                $student = $students->get($studentId);

                if (! $student instanceof Student) {
                    throw ValidationException::withMessages([
                        'data.students' => __('app.messages.validation.select_active_student'),
                    ]);
                }

                $this->enrollStudent($group, $student);
            }

            $this->createSchedules($group);

            return $group;
        });
    }

    private function createSchedules(TeachingGroup $group): void
    {
        foreach ($this->sessionTimes as $sessionTime) {
            try {
                Schedule::query()->create([
                    'teaching_group_id' => $group->getKey(),
                    'recurrence' => ScheduleRecurrence::Weekly,
                    'interval' => 1,
                    'weekdays' => [$sessionTime['weekday']],
                    'starts_on' => $this->scheduleStartsOn ?? now(app(TenantContext::class)->timezone())->toDateString(),
                    'ends_on' => $this->scheduleEndsOn,
                    'start_time' => $sessionTime['start_time'],
                    'end_time' => $sessionTime['end_time'],
                    'status' => ScheduleStatus::Active,
                ]);
            } catch (ValidationException $exception) {
                $message = collect($exception->errors())->flatten()->first();

                throw ValidationException::withMessages([
                    'data.session_times' => is_string($message) && $message !== ''
                        ? $message
                        : __('app.messages.errors.schedule_failed'),
                ]);
            } catch (AuthorizationException|InvalidArgumentException $exception) {
                throw ValidationException::withMessages([
                    'data.session_times' => $exception->getMessage(),
                ]);
            } catch (Throwable $exception) {
                report($exception);

                throw ValidationException::withMessages([
                    'data.session_times' => __('app.messages.errors.schedule_failed'),
                ]);
            }
        }
    }

    private function enrollStudent(TeachingGroup $group, Student $student): void
    {
        try {
            app(EnrollStudent::class)->handle(
                $student,
                $group,
                $group->default_billing_type,
                $group->default_price,
            );
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            throw ValidationException::withMessages([
                'data.students' => is_string($message) && $message !== ''
                    ? $message
                    : __('app.messages.errors.enrollment_failed'),
            ]);
        } catch (AuthorizationException|InvalidArgumentException $exception) {
            throw ValidationException::withMessages([
                'data.students' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'data.students' => __('app.messages.errors.enrollment_failed'),
            ]);
        }
    }

    /**
     * @return array<int, array{weekday: int, start_time: string, end_time: string|null}>
     */
    private function normalizeSessionTimes(mixed $sessionTimes): array
    {
        if (! is_array($sessionTimes)) {
            return [];
        }

        return collect($sessionTimes)
            ->filter(fn (mixed $row): bool => is_array($row)
                && filled($row['weekday'] ?? null)
                && filled($row['start_time'] ?? null))
            ->map(fn (array $row): array => [
                'weekday' => (int) $row['weekday'],
                'start_time' => (string) $row['start_time'],
                'end_time' => filled($row['end_time'] ?? null) ? (string) $row['end_time'] : null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, int>
     */
    private function normalizeStudentIds(mixed $studentIds): array
    {
        return array_values(array_unique(array_map(
            static fn (mixed $id): int => (int) $id,
            array_filter((array) $studentIds, static fn (mixed $id): bool => filled($id)),
        )));
    }
}
