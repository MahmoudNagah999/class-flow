<?php

namespace App\Models;

use App\Enums\BillingType;
use App\Enums\EnrollmentStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\EnrollmentFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property BillingType $billing_type
 * @property EnrollmentStatus $status
 */
#[Fillable([
    'student_id',
    'teaching_group_id',
    'billing_type',
    'agreed_price',
    'status',
    'enrolled_at',
    'cancelled_at',
])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use BelongsToTenant, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Enrollment $enrollment): void {
            $tenant = app(TenantContext::class)->current();

            if ($tenant === null) {
                throw new AuthorizationException('A current tenant is required to save this enrollment.');
            }

            $student = Student::query()->find($enrollment->student_id);
            $group = TeachingGroup::query()->find($enrollment->teaching_group_id);

            if (
                $student === null
                || $group === null
                || (string) $student->tenant_id !== (string) $tenant->getKey()
                || (string) $group->tenant_id !== (string) $tenant->getKey()
            ) {
                throw new AuthorizationException('The student and teaching group must belong to the current tenant.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'billing_type' => BillingType::class,
            'status' => EnrollmentStatus::class,
            'agreed_price' => 'decimal:2',
            'enrolled_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Student, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function teachingGroup(): BelongsTo
    {
        return $this->belongsTo(TeachingGroup::class);
    }

    public function group(): BelongsTo
    {
        return $this->teachingGroup();
    }
}
