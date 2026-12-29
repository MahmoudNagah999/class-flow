<?php

namespace App\Filament\Resources\TeachingGroups\Pages;

use App\Actions\EnrollStudent;
use App\Enums\GroupType;
use App\Enums\StudentStatus;
use App\Filament\Resources\TeachingGroups\TeachingGroupResource;
use App\Models\Student;
use App\Models\TeachingGroup;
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

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $studentIds = $this->normalizeStudentIds($data['students'] ?? []);
        unset($data['students']);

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

            return $group;
        });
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
