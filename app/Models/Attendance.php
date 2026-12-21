<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\AttendanceFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'session_id',
    'enrollment_id',
    'status',
    'chargeable',
    'recorded_at',
])]
class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use BelongsToTenant, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Attendance $attendance): void {
            $tenant = app(TenantContext::class)->current();
            $session = Session::query()->find($attendance->session_id);
            $enrollment = Enrollment::query()->find($attendance->enrollment_id);

            if (
                $tenant === null
                || $session === null
                || $enrollment === null
                || (string) $session->tenant_id !== (string) $tenant->getKey()
                || (string) $enrollment->tenant_id !== (string) $tenant->getKey()
                || (string) $session->teaching_group_id !== (string) $enrollment->teaching_group_id
            ) {
                throw new AuthorizationException('Attendance must use a session and enrollment from the same teaching group and tenant.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'chargeable' => 'boolean',
            'recorded_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
