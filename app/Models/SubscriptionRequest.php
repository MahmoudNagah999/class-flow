<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\SubscriptionRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A teacher's request to subscribe, waiting for the platform owner to check the
 * transfer receipt. Not tenant-scoped, like subscriptions themselves.
 *
 * @property int $subscription_id
 * @property int $plan_id
 * @property string $amount
 * @property PaymentMethod $method
 * @property string|null $reference
 * @property string $receipt_path
 * @property SubscriptionRequestStatus $status
 * @property string|null $rejection_reason
 * @property Carbon|null $reviewed_at
 * @property Carbon $created_at
 */
#[Fillable(['subscription_id', 'plan_id', 'amount', 'method', 'reference', 'receipt_path', 'status', 'rejection_reason', 'reviewed_at'])]
class SubscriptionRequest extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'status' => SubscriptionRequestStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
