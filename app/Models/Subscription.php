<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Subscriptions are intentionally not tenant-scoped so the platform panel can
 * query them across every tenant without a current tenant context.
 *
 * @property int $tenant_id
 * @property int|null $plan_id
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon|null $suspended_at
 */
#[Fillable(['tenant_id', 'plan_id', 'starts_at', 'ends_at', 'suspended_at'])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'suspended_at' => 'datetime',
        ];
    }

    /**
     * Derive the status from the subscription dates and plan.
     */
    public function status(): SubscriptionStatus
    {
        if ($this->suspended_at !== null) {
            return SubscriptionStatus::Suspended;
        }

        if ($this->ends_at->lessThanOrEqualTo(now())) {
            return SubscriptionStatus::Expired;
        }

        if ($this->plan_id === null) {
            return SubscriptionStatus::Trial;
        }

        return SubscriptionStatus::Active;
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * @return HasMany<SubscriptionPayment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class);
    }
}
