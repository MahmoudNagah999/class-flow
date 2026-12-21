<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\ScheduleFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 */
#[Fillable([
    'teaching_group_id',
    'name',
    'recurrence',
    'interval',
    'weekdays',
    'starts_on',
    'ends_on',
    'start_time',
    'end_time',
    'status',
])]
class Schedule extends Model
{
    /** @use HasFactory<ScheduleFactory> */
    use BelongsToTenant, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Schedule $schedule): void {
            $tenant = app(TenantContext::class)->current();
            $group = TeachingGroup::query()->find($schedule->teaching_group_id);

            if (
                $tenant === null
                || $group === null
                || (string) $group->tenant_id !== (string) $tenant->getKey()
            ) {
                throw new AuthorizationException('The teaching group must belong to the current tenant.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'interval' => 'integer',
            'weekdays' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function teachingGroup(): BelongsTo
    {
        return $this->belongsTo(TeachingGroup::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }
}
