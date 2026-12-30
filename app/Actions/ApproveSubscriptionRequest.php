<?php

namespace App\Actions;

use App\Enums\SubscriptionRequestStatus;
use App\Models\SubscriptionRequest;
use Illuminate\Support\Facades\DB;

class ApproveSubscriptionRequest
{
    public function __construct(private RecordSubscriptionPayment $recordPayment) {}

    /**
     * Record the payment, which extends the subscription. Approving a request
     * that was already reviewed is a no-op.
     */
    public function handle(SubscriptionRequest $request): bool
    {
        return DB::transaction(function () use ($request): bool {
            $locked = SubscriptionRequest::query()->lockForUpdate()->findOrFail($request->getKey());

            if ($locked->status !== SubscriptionRequestStatus::Pending) {
                return false;
            }

            $this->recordPayment->handle(
                subscription: $locked->subscription_id,
                plan: $locked->plan_id,
                amount: $locked->amount,
                method: $locked->method,
                reference: $locked->reference,
                receiptPath: $locked->receipt_path,
            );

            $locked->update([
                'status' => SubscriptionRequestStatus::Approved,
                'reviewed_at' => now(),
            ]);

            return true;
        });
    }
}
