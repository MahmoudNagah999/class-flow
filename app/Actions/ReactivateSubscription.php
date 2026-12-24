<?php

namespace App\Actions;

use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class ReactivateSubscription
{
    /**
     * Lift the suspension of the subscription. Reactivating a subscription that
     * is not suspended is a no-op so repeated submissions stay harmless.
     */
    public function handle(Subscription|int $subscription): Subscription
    {
        $subscriptionId = $subscription instanceof Subscription
            ? $subscription->getKey()
            : $subscription;

        return DB::transaction(function () use ($subscriptionId): Subscription {
            $lockedSubscription = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($subscriptionId);

            if (! $lockedSubscription->isSuspended()) {
                return $lockedSubscription;
            }

            $lockedSubscription->suspended_at = null;
            $lockedSubscription->save();

            return $lockedSubscription;
        });
    }

    public function __invoke(Subscription|int $subscription): Subscription
    {
        return $this->handle($subscription);
    }
}
