<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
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

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * Whether the subscription ends within the given number of days.
     *
     * Mirrors the `endingWithin` scope for an already loaded subscription.
     */
    public function endsWithinDays(int $days): bool
    {
        return $this->ends_at->lessThanOrEqualTo(now()->addDays($days));
    }

    /**
     * Push the paid period forward by the given number of days.
     *
     * The extension starts from the current end date while the subscription is
     * still running, otherwise from the moment the period is renewed.
     */
    public function extendEndsAtBy(int $days): void
    {
        $base = $this->ends_at->isFuture() ? $this->ends_at->copy() : now();

        $this->ends_at = $base->addDays($days);
    }

    /**
     * Limit the query to suspended subscriptions.
     *
     * @param  Builder<Subscription>  $query
     */
    public function scopeSuspended(Builder $query): void
    {
        $query->whereNotNull('suspended_at');
    }

    /**
     * Limit the query to subscriptions that ended without being suspended.
     *
     * @param  Builder<Subscription>  $query
     */
    public function scopeExpired(Builder $query): void
    {
        $query->whereNull('suspended_at')->where('ends_at', '<=', now());
    }

    /**
     * Limit the query to unexpired trials that have no plan yet.
     *
     * @param  Builder<Subscription>  $query
     */
    public function scopeTrial(Builder $query): void
    {
        $query->whereNull('suspended_at')
            ->where('ends_at', '>', now())
            ->whereNull('plan_id');
    }

    /**
     * Limit the query to unexpired paid subscriptions.
     *
     * @param  Builder<Subscription>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('suspended_at')
            ->where('ends_at', '>', now())
            ->whereNotNull('plan_id');
    }

    /**
     * Limit the query to unexpired, non-suspended subscriptions ending soon.
     *
     * @param  Builder<Subscription>  $query
     */
    public function scopeEndingWithin(Builder $query, int $days): void
    {
        $query->whereNull('suspended_at')
            ->where('ends_at', '>', now())
            ->where('ends_at', '<=', now()->addDays($days));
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
