<?php

namespace App\Models;

use App\Enums\ScheduleRecurrence;
use App\Enums\ScheduleStatus;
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
use Illuminate\Validation\ValidationException;

/**
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 * @property ScheduleRecurrence $recurrence
 * @property ScheduleStatus $status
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
                throw new AuthorizationException(__('app.messages.errors.teaching_group_tenant'));
            }

            $validationErrors = $schedule->validationErrors();

            if ($validationErrors !== []) {
                throw ValidationException::withMessages($validationErrors);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'recurrence' => ScheduleRecurrence::class,
            'interval' => 'integer',
            'weekdays' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'status' => ScheduleStatus::class,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationErrors(): array
    {
        $errors = [];

        if (
            filled($this->start_time)
            && filled($this->end_time)
            && Carbon::parse($this->end_time)->format('H:i:s') <= Carbon::parse($this->start_time)->format('H:i:s')
        ) {
            $errors['end_time'] = __('app.messages.validation.end_time_after_start');
        }

        if (filled($this->starts_on) && filled($this->ends_on) && $this->ends_on->lt($this->starts_on)) {
            $errors['ends_on'] = __('app.messages.validation.end_date_on_or_after_start');
        }

        if ($this->recurrence === ScheduleRecurrence::Weekly && empty($this->weekdays)) {
            $errors['weekdays'] = __('app.messages.validation.weekday_required');
        }

        return $errors;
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
