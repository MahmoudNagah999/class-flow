<?php

namespace App\Models;

use App\Enums\SessionStatus;
use App\Enums\SessionType;
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\SessionFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property SessionStatus $status
 * @property SessionType $type
 */
#[Fillable([
    'teaching_group_id',
    'schedule_id',
    'type',
    'original_session_id',
    'starts_at',
    'ends_at',
    'status',
    'cancelled_at',
])]
class Session extends Model
{
    protected $table = 'class_sessions';

    protected $attributes = [
        'type' => SessionType::Regular->value,
    ];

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
                throw new AuthorizationException(__('app.messages.errors.teaching_group_tenant'));
            }

            if ($session->schedule_id !== null) {
                $schedule = Schedule::query()->find($session->schedule_id);

                if (
                    $schedule === null
                    || (string) $schedule->teaching_group_id !== (string) $session->teaching_group_id
                ) {
                    throw new AuthorizationException(__('app.messages.errors.schedule_same_teaching_group'));
                }
            }

            $validationErrors = $session->validationErrors();

            if ($validationErrors !== []) {
                throw ValidationException::withMessages($validationErrors);
            }

            if ($session->original_session_id !== null) {
                $originalSession = Session::query()->find($session->original_session_id);

                if (
                    $originalSession === null
                    || (string) $originalSession->tenant_id !== (string) $tenant->getKey()
                ) {
                    throw ValidationException::withMessages([
                        'original_session_id' => __('app.messages.validation.original_session_same_tenant'),
                    ]);
                }

                if ($originalSession->is($session)) {
                    throw ValidationException::withMessages([
                        'original_session_id' => __('app.messages.validation.session_cannot_be_own_original'),
                    ]);
                }

                if ((string) $originalSession->teaching_group_id !== (string) $session->teaching_group_id) {
                    throw ValidationException::withMessages([
                        'original_session_id' => __('app.messages.validation.original_session_same_group'),
                    ]);
                }

                if ($session->type !== SessionType::Makeup) {
                    throw ValidationException::withMessages([
                        'original_session_id' => __('app.messages.validation.only_makeup_reference_original'),
                    ]);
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
            'type' => SessionType::class,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function validationErrors(): array
    {
        if (
            filled($this->starts_at)
            && filled($this->ends_at)
            && Carbon::parse($this->ends_at)->lessThanOrEqualTo(Carbon::parse($this->starts_at))
        ) {
            return ['ends_at' => __('app.messages.validation.end_time_after_start')];
        }

        return [];
    }

    public function teachingGroup(): BelongsTo
    {
        return $this->belongsTo(TeachingGroup::class);
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function originalSession(): BelongsTo
    {
        return $this->belongsTo(self::class, 'original_session_id');
    }

    public function replacementSessions(): HasMany
    {
        return $this->hasMany(self::class, 'original_session_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
