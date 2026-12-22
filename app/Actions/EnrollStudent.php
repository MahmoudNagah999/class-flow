<?php

namespace App\Actions;

use App\Enums\BillingType;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class EnrollStudent
{
    public function handle(
        Student $student,
        TeachingGroup $group,
        BillingType|string|null $billingType = null,
        int|float|string|null $agreedPrice = null,
        ?string $enrolledAt = null,
    ): Enrollment {
        $tenant = app(TenantContext::class)->current();

        if ($tenant === null) {
            throw new AuthorizationException('The student and teaching group must belong to the current tenant.');
        }

        return DB::transaction(function () use ($student, $group, $billingType, $agreedPrice, $enrolledAt, $tenant): Enrollment {
            $lockedStudent = Student::query()
                ->lockForUpdate()
                ->find($student->getKey());
            $currentGroup = TeachingGroup::query()->find($group->getKey());

            if (
                $lockedStudent === null
                || $currentGroup === null
                || (string) $lockedStudent->tenant_id !== (string) $tenant->getKey()
                || (string) $currentGroup->tenant_id !== (string) $tenant->getKey()
            ) {
                throw new AuthorizationException('The student and teaching group must belong to the current tenant.');
            }

            $price = $agreedPrice ?? $currentGroup->default_price;

            if (! is_numeric($price) || (float) $price < 0) {
                throw ValidationException::withMessages([
                    'agreed_price' => 'The agreed price must be a non-negative number.',
                ]);
            }

            $billingType = $billingType instanceof BillingType
                ? $billingType
                : BillingType::tryFrom((string) ($billingType ?? $currentGroup->default_billing_type->value));

            if ($billingType === null) {
                throw new InvalidArgumentException('Invalid billing type.');
            }

            $activeEnrollmentExists = Enrollment::query()
                ->where('student_id', $lockedStudent->getKey())
                ->where('teaching_group_id', $currentGroup->getKey())
                ->where('status', EnrollmentStatus::Active)
                ->exists();

            if ($activeEnrollmentExists) {
                throw new InvalidArgumentException('The student is already actively enrolled in this teaching group.');
            }

            return Enrollment::query()->create([
                'student_id' => $lockedStudent->getKey(),
                'teaching_group_id' => $currentGroup->getKey(),
                'billing_type' => $billingType,
                'agreed_price' => $price,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => $enrolledAt ?? now(),
            ]);
        });
    }

    public function execute(
        Student $student,
        TeachingGroup $group,
        BillingType|string|null $billingType = null,
        int|float|string|null $agreedPrice = null,
        ?string $enrolledAt = null,
    ): Enrollment {
        return $this->handle($student, $group, $billingType, $agreedPrice, $enrolledAt);
    }

    public function __invoke(
        Student $student,
        TeachingGroup $group,
        BillingType|string|null $billingType = null,
        int|float|string|null $agreedPrice = null,
        ?string $enrolledAt = null,
    ): Enrollment {
        return $this->handle($student, $group, $billingType, $agreedPrice, $enrolledAt);
    }
}
