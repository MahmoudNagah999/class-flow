<?php

namespace App\Models;

use App\Enums\SessionStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\SessionFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property SessionStatus $status
 */
#[Fillable([
    'teaching_group_id',
    'schedule_id',
    'starts_at',
    'ends_at',
    'status',
    'cancelled_at',
])]
class Session extends Model
{
    protected $table = 'class_sessions';

    /** @use HasFactory<SessionFactory> */
    use BelongsToTenant, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Session $session): void {
            $tenant = app(TenantContext::class)->current();
            $group = TeachingGroup::query()->find($session->teaching_group_id);

            if (
                $tenant === null
                || $group === null
                || (string) $group->tenant_id !== (string) $tenant->getKey()
            ) {
                throw new AuthorizationException('The teaching group must belong to the current tenant.');
            }

            if ($session->schedule_id !== null) {
                $schedule = Schedule::query()->find($session->schedule_id);

                if (
                    $schedule === null
                    || (string) $schedule->teaching_group_id !== (string) $session->teaching_group_id
                ) {
                    throw new AuthorizationException('The schedule must belong to the same teaching group.');
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => SessionStatus::class,
        ];
    }

    public function teachingGroup(): BelongsTo
    {
        return $this->belongsTo(TeachingGroup::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
