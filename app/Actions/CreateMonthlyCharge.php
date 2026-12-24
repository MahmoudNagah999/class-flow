<?php

namespace App\Actions;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Models\Charge;
use App\Models\Student;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

class CreateMonthlyCharge
{
    public function handle(
        Student $student,
        int|float|string $amount,
        ?string $billingPeriod = null,
        ?string $dueDate = null,
        ?string $description = null,
    ): Charge {
        $tenant = app(TenantContext::class)->current();

        if ($tenant === null || (string) $student->tenant_id !== (string) $tenant->getKey()) {
            throw new AuthorizationException('The student must belong to the current tenant.');
        }

        if ((float) $amount <= 0) {
            throw new InvalidArgumentException('Charge amount must be greater than zero.');
        }

        if (
            ! is_string($billingPeriod)
            || preg_match('/\A\d{4}-(0[1-9]|1[0-2])\z/', $billingPeriod) !== 1
        ) {
            throw new InvalidArgumentException('Billing period must be in YYYY-MM format with a valid month.');
        }

        return Charge::query()->create([
            'student_id' => $student->getKey(),
            'charge_type' => ChargeType::Monthly,
            'status' => ChargeStatus::Valid,
            'amount' => $amount,
            'billing_period' => $billingPeriod,
            'due_date' => $dueDate,
            'description' => $description,
        ]);
    }

    public function execute(
        Student $student,
        int|float|string $amount,
        ?string $billingPeriod = null,
        ?string $dueDate = null,
        ?string $description = null,
    ): Charge {
        return $this->handle($student, $amount, $billingPeriod, $dueDate, $description);
    }

    public function __invoke(
        Student $student,
        int|float|string $amount,
        ?string $billingPeriod = null,
        ?string $dueDate = null,
        ?string $description = null,
    ): Charge {
        return $this->handle($student, $amount, $billingPeriod, $dueDate, $description);
    }
}
