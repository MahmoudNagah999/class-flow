<?php

namespace App\Models;

use App\Enums\BillingType;
use App\Enums\GroupType;
use App\Models\Concerns\BelongsToTenant;
use App\Tenancy\TenantContext;
use Database\Factories\TeachingGroupFactory;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property BillingType $default_billing_type
 * @property GroupType $group_type
 */
#[Fillable([
    'name',
    'subject_id',
    'grade_id',
    'group_type',
    'default_billing_type',
    'default_price',
    'status',
])]
class TeachingGroup extends Model
{
    /** @use HasFactory<TeachingGroupFactory> */
    use BelongsToTenant, HasFactory;

    protected static function booted(): void
    {
        static::saving(function (TeachingGroup $group): void {
            $tenant = app(TenantContext::class)->current();

            if ($tenant === null) {
                throw new AuthorizationException('A current tenant is required to save this teaching group.');
            }

            if ($group->subject_id !== null) {
                $subject = Subject::query()->find($group->subject_id);

                if ($subject === null || (string) $subject->tenant_id !== (string) $tenant->getKey()) {
                    throw new AuthorizationException('The subject must belong to the current tenant.');
                }
            }

            if ($group->grade_id !== null) {
                $grade = Grade::query()->find($group->grade_id);

                if ($grade === null || (string) $grade->tenant_id !== (string) $tenant->getKey()) {
                    throw new AuthorizationException('The grade must belong to the current tenant.');
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'group_type' => GroupType::class,
            'default_billing_type' => BillingType::class,
            'default_price' => 'decimal:2',
        ];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(Session::class);
    }
}
