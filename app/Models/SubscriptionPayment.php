<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Database\Factories\SubscriptionPaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Platform-level payment for a subscription, separate from the tenant-scoped
 * student payments stored in the `payments` table.
 *
 * @property int $subscription_id
 * @property int $plan_id
 * @property string $amount
 * @property PaymentMethod $method
 * @property string|null $reference
 * @property string|null $receipt_path
 * @property Carbon $paid_at
 */
#[Fillable(['subscription_id', 'plan_id', 'amount', 'method', 'reference', 'receipt_path', 'paid_at'])]
class SubscriptionPayment extends Model
{
    /** @use HasFactory<SubscriptionPaymentFactory> */
    use HasFactory;

    /**
     * Receipts live on the private disk (storage/app/private).
     */
    public static function receiptDisk(): string
    {
        return 'local';
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'method' => PaymentMethod::class,
            'paid_at' => 'datetime',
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
