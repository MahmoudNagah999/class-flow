<?php

namespace App\Actions;

use App\Enums\SubscriptionRequestStatus;
use App\Models\SubscriptionRequest;

class RejectSubscriptionRequest
{
    /**
     * Only a pending request can be rejected.
     */
    public function handle(SubscriptionRequest $request, string $reason): bool
    {
        return SubscriptionRequest::query()
            ->whereKey($request->getKey())
            ->where('status', SubscriptionRequestStatus::Pending)
            ->update([
                'status' => SubscriptionRequestStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
            ]) === 1;
    }
}
