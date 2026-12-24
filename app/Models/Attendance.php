<?php

namespace App\Models;

use App\Actions\CreatePerSessionCharge;
use App\Enums\AttendanceStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\AttendanceFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

/**
 * @property AttendanceStatus $status
 */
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

    public function save(array $options = []): bool
    {
        $shouldSyncCharge = ! $this->exists || $this->isDirty('status');

        return DB::transaction(function () use ($options, $shouldSyncCharge): bool {
            $saved = parent::save($options);

            if ($saved && $shouldSyncCharge) {
                app(CreatePerSessionCharge::class)->handle($this);
            }

            return $saved;
        });
    }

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

            if (! $attendance->exists && $enrollment->status !== EnrollmentStatus::Active) {
                throw new AuthorizationException('Attendance can only be recorded for an active enrollment.');
            }

            if (! $attendance->exists || $attendance->isDirty('status')) {
                if (($userId = auth()->id()) !== null) {
                    $attendance->marked_by = $userId;
                }
            }

            $attendance->chargeable = $attendance->status->isChargeable();

            if (blank($attendance->getAttributes()['recorded_at'] ?? null)) {
                $attendance->recorded_at = now();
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

    public function markedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
