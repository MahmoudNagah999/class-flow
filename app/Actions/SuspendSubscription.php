<?php

namespace App\Actions;

use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

class SuspendSubscription
{
    /**
     * Suspend the subscription. Suspending an already suspended subscription is
     * a no-op so repeated submissions keep the original suspension moment.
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

            if ($lockedSubscription->isSuspended()) {
                return $lockedSubscription;
            }

            $lockedSubscription->suspended_at = now();
            $lockedSubscription->save();

            return $lockedSubscription;
        });
    }

    public function __invoke(Subscription|int $subscription): Subscription
    {
        return $this->handle($subscription);
    }
}
