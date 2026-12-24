<?php

namespace App\Filament\Platform\Widgets;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TenantStatusOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getHeading(): ?string
    {
        return 'Tenants by subscription status';
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        $counts = $this->statusCounts();

        return [
            Stat::make(SubscriptionStatus::Trial->label(), $counts[SubscriptionStatus::Trial->value])
                ->description('Unexpired trials without a plan')
                ->color(SubscriptionStatus::Trial->color()),
            Stat::make(SubscriptionStatus::Active->label(), $counts[SubscriptionStatus::Active->value])
                ->description('Paid subscriptions that have not ended')
                ->color(SubscriptionStatus::Active->color()),
            Stat::make(SubscriptionStatus::Expired->label(), $counts[SubscriptionStatus::Expired->value])
                ->description('Subscriptions whose period ended')
                ->color(SubscriptionStatus::Expired->color()),
            Stat::make(SubscriptionStatus::Suspended->label(), $counts[SubscriptionStatus::Suspended->value])
                ->description('Subscriptions suspended by the platform')
                ->color(SubscriptionStatus::Suspended->color()),
        ];
    }

    /**
     * Number of subscriptions per derived status.
     *
     * @return array<string, int>
     */
    public function statusCounts(): array
    {
        return [
            SubscriptionStatus::Trial->value => Subscription::query()->trial()->count(),
            SubscriptionStatus::Active->value => Subscription::query()->active()->count(),
            SubscriptionStatus::Expired->value => Subscription::query()->expired()->count(),
            SubscriptionStatus::Suspended->value => Subscription::query()->suspended()->count(),
        ];
    }
}
