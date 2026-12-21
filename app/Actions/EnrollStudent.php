<?php

namespace App\Actions;

use App\Enums\BillingType;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\TeachingGroup;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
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

        if (
            $tenant === null
            || (string) $student->tenant_id !== (string) $tenant->getKey()
            || (string) $group->tenant_id !== (string) $tenant->getKey()
        ) {
            throw new AuthorizationException('The student and teaching group must belong to the current tenant.');
        }

        $activeEnrollmentExists = Enrollment::query()
            ->where('student_id', $student->getKey())
            ->where('teaching_group_id', $group->getKey())
            ->where('status', EnrollmentStatus::Active)
            ->exists();

        if ($activeEnrollmentExists) {
            throw new InvalidArgumentException('The student is already actively enrolled in this teaching group.');
        }

        $billingType = $billingType instanceof BillingType
            ? $billingType
            : BillingType::tryFrom((string) ($billingType ?? $group->default_billing_type->value));

        if ($billingType === null) {
            throw new InvalidArgumentException('Invalid billing type.');
        }

        $price = $agreedPrice ?? $group->default_price;

        return Enrollment::query()->create([
            'student_id' => $student->getKey(),
            'teaching_group_id' => $group->getKey(),
            'billing_type' => $billingType,
            'agreed_price' => $price,
            'status' => EnrollmentStatus::Active,
            'enrolled_at' => $enrolledAt ?? now(),
        ]);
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
