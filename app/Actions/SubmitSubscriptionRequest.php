<?php

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Enums\SubscriptionRequestStatus;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SubscriptionRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitSubscriptionRequest
{
    /**
     * The amount always comes from the plan, never from the teacher. Only one
     * request may be pending per subscription.
     */
    public function handle(
        Subscription $subscription,
        int $planId,
        PaymentMethod $method,
        string $receiptPath,
        ?string $reference = null,
    ): SubscriptionRequest {
        return DB::transaction(function () use ($subscription, $planId, $method, $receiptPath, $reference): SubscriptionRequest {
            $locked = Subscription::query()->lockForUpdate()->findOrFail($subscription->getKey());

            if ($locked->isSuspended()) {
                throw ValidationException::withMessages(['plan' => __('billing.suspended')]);
            }

            $pending = SubscriptionRequest::query()
                ->where('subscription_id', $locked->getKey())
                ->where('status', SubscriptionRequestStatus::Pending)
                ->exists();

            if ($pending) {
                throw ValidationException::withMessages(['plan' => __('billing.already_pending')]);
            }

            $plan = Plan::query()->where('is_active', true)->find($planId);

            if ($plan === null) {
                throw ValidationException::withMessages(['plan' => __('billing.plan_unavailable')]);
            }

            return SubscriptionRequest::query()->create([
                'subscription_id' => $locked->getKey(),
                'plan_id' => $plan->getKey(),
                'amount' => $plan->price,
                'method' => $method,
                'reference' => $reference,
                'receipt_path' => $receiptPath,
                'status' => SubscriptionRequestStatus::Pending,
            ]);
        });
    }
}
