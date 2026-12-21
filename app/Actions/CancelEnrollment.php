<?php

namespace App\Actions;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Tenancy\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;

class CancelEnrollment
{
    public function handle(Enrollment $enrollment, ?string $cancelledAt = null): Enrollment
    {
        $tenant = app(TenantContext::class)->current();

        if (
            $tenant === null
            || (string) $enrollment->tenant_id !== (string) $tenant->getKey()
        ) {
            throw new AuthorizationException('The enrollment must belong to the current tenant.');
        }

        if ($enrollment->status === EnrollmentStatus::Cancelled) {
            return $enrollment;
        }

        $enrollment->update([
            'status' => EnrollmentStatus::Cancelled,
            'cancelled_at' => $cancelledAt ?? now(),
        ]);

        return $enrollment->refresh();
    }

    public function execute(Enrollment $enrollment, ?string $cancelledAt = null): Enrollment
    {
        return $this->handle($enrollment, $cancelledAt);
    }

    public function __invoke(Enrollment $enrollment, ?string $cancelledAt = null): Enrollment
    {
        return $this->handle($enrollment, $cancelledAt);
    }
}
