<?php

namespace App\Models;

use App\Enums\ChargeStatus;
use App\Enums\ChargeType;
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\ChargeFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * @property ChargeStatus $status
 * @property ChargeType $charge_type
 */
#[Fillable([
    'student_id',
    'enrollment_id',
    'session_id',
    'attendance_id',
    'charge_type',
    'status',
    'amount',
    'billing_period',
    'due_date',
    'description',
])]
class Charge extends Model
{
    /** @use HasFactory<ChargeFactory> */
    use BelongsToTenant, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Charge $charge): void {
            if ((float) $charge->amount <= 0) {
                throw new InvalidArgumentException('Charge amount must be greater than zero.');
            }

            $tenant = app(TenantContext::class)->current();
            $student = Student::query()->find($charge->student_id);

            if (
                $tenant === null
                || $student === null
                || (string) $student->tenant_id !== (string) $tenant->getKey()
            ) {
                throw new AuthorizationException('The charge must belong to a student in the current tenant.');
            }

            foreach ([
                'enrollment_id' => Enrollment::class,
                'session_id' => Session::class,
                'attendance_id' => Attendance::class,
            ] as $attribute => $modelClass) {
                $recordId = $charge->getAttribute($attribute);

                if ($recordId === null) {
                    continue;
                }

                $record = $modelClass::query()->find($recordId);

                if ($record === null || (string) $record->tenant_id !== (string) $tenant->getKey()) {
                    throw new AuthorizationException('Charge references must belong to the current tenant.');
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'charge_type' => ChargeType::class,
            'status' => ChargeStatus::class,
            'amount' => 'decimal:2',
            'due_date' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }
}
