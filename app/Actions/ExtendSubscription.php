<?php

namespace App\Actions;

use App\Models\Subscription;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ExtendSubscription
{
    /**
     * Push the subscription period forward by the given number of days.
     *
     * The row is locked for the transaction and the extension starts from the
     * current end date while the period is still running, otherwise from now.
     */
    public function handle(Subscription|int $subscription, int $days): Subscription
    {
        if ($days < 1) {
            throw new InvalidArgumentException('Extension days must be at least one.');
        }

        $subscriptionId = $subscription instanceof Subscription
            ? $subscription->getKey()
            : $subscription;

        return DB::transaction(function () use ($subscriptionId, $days): Subscription {
            $lockedSubscription = Subscription::query()
                ->lockForUpdate()
                ->findOrFail($subscriptionId);

            $lockedSubscription->extendEndsAtBy($days);
            $lockedSubscription->save();

            return $lockedSubscription;
        });
    }

    public function __invoke(Subscription|int $subscription, int $days): Subscription
    {
        return $this->handle($subscription, $days);
    }
}
