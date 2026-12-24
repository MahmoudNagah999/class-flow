<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class RecordSubscriptionPayment
{
    /**
     * Record a platform payment and extend the subscription by the plan duration.
     *
     * The subscription row is locked for the whole transaction so concurrent
     * submissions cannot extend the same period twice. Suspensions are left
     * untouched: recording a payment never lifts a suspension.
     */
    public function handle(
        Subscription|int $subscription,
        Plan|int $plan,
        int|float|string $amount,
        PaymentMethod|string $method,
        ?string $reference = null,
        ?string $receiptPath = null,
        CarbonInterface|string|null $paidAt = null,
    ): SubscriptionPayment {
        $method = $method instanceof PaymentMethod
            ? $method
            : PaymentMethod::tryFrom((string) $method);

        if ($method === null) {
            throw new InvalidArgumentException('Invalid payment method.');
        }

        if ((float) $amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }

        $subscriptionId = $subscription instanceof Subscription
            ? $subscription->getKey()
            : $subscription;
        $planId = $plan instanceof Plan ? $plan->getKey() : $plan;
        $paidAt ??= now();

        return DB::transaction(function () use ($subscriptionId, $planId, $amount, $method, $reference, $receiptPath, $paidAt): SubscriptionPayment {
            $lockedSubscription = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($subscriptionId);

            $lockedPlan = Plan::query()->findOrFail($planId);

            if (! $lockedPlan->is_active && (string) $lockedSubscription->plan_id !== (string) $lockedPlan->getKey()) {
                throw ValidationException::withMessages([
                    'plan_id' => 'Inactive plans cannot be selected.',
                ]);
            }

            $payment = $lockedSubscription->payments()->create([
                'plan_id' => $lockedPlan->getKey(),
                'amount' => $amount,
                'method' => $method,
                'reference' => $reference,
                'receipt_path' => $receiptPath,
                'paid_at' => $paidAt instanceof CarbonInterface ? $paidAt : Carbon::parse($paidAt),
            ]);

            $lockedSubscription->plan_id = $lockedPlan->getKey();
            $lockedSubscription->extendEndsAtBy($lockedPlan->duration_days);
            $lockedSubscription->save();

            return $payment;
        });
    }

    public function __invoke(
        Subscription|int $subscription,
        Plan|int $plan,
        int|float|string $amount,
        PaymentMethod|string $method,
        ?string $reference = null,
        ?string $receiptPath = null,
        CarbonInterface|string|null $paidAt = null,
    ): SubscriptionPayment {
        return $this->handle($subscription, $plan, $amount, $method, $reference, $receiptPath, $paidAt);
    }
}
