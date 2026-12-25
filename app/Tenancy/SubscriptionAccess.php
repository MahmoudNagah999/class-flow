<?php

namespace App\Tenancy;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;

/**
 * Answers whether the current workspace may use the application, using the
 * subscription status derived by the Subscription model.
 */
class SubscriptionAccess
{
    public function __construct(private TenantContext $tenantContext) {}

    /**
     * The subscription of the current workspace, when it has one.
     */
    public function subscription(): ?Subscription
    {
        return $this->tenantContext->current()?->subscription;
    }

    /**
     * The status of the current workspace subscription.
     *
     * A null status means the workspace has no subscription at all.
     */
    public function status(): ?SubscriptionStatus
    {
        return $this->subscription()?->status();
    }

    /**
     * Whether the current workspace is restricted to the home page.
     *
     * Workspaces without a subscription, and workspaces whose subscription is
     * expired or suspended, are blocked.
     */
    public function isBlocked(): bool
    {
        return ! in_array($this->status(), [SubscriptionStatus::Trial, SubscriptionStatus::Active], true);
    }
}
