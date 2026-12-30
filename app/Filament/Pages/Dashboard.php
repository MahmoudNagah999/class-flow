<?php

namespace App\Filament\Pages;

use App\Enums\SubscriptionStatus;
use App\Tenancy\SubscriptionAccess;
use App\Tenancy\TenantContext;
use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    public function content(Schema $schema): Schema
    {
        $content = parent::content($schema);

        return $content->components([
            $this->subscriptionNotice(),
            ...$content->getComponents(),
        ]);
    }

    /**
     * The banner that tells the teacher where the workspace subscription stands.
     */
    private function subscriptionNotice(): View
    {
        $subscriptionAccess = app(SubscriptionAccess::class);
        $subscription = $subscriptionAccess->subscription();

        if ($subscription === null || $subscriptionAccess->isBlocked()) {
            return View::make('filament.dashboard.subscription-notice')->viewData([
                'color' => 'danger',
                'icon' => Heroicon::OutlinedExclamationTriangle,
                'heading' => match ($subscriptionAccess->status()) {
                    SubscriptionStatus::Suspended => __('dashboard.subscription_suspended'),
                    SubscriptionStatus::Expired => __('dashboard.subscription_expired'),
                    default => __('dashboard.subscription_missing'),
                },
                'description' => __('dashboard.subscription_renew_instruction'),
                'url' => Subscription::getUrl(),
            ]);
        }

        $endsAt = $subscription->ends_at
            ->copy()
            ->setTimezone(app(TenantContext::class)->timezone());
        $isEndingSoon = $subscription->endsWithinDays(2);

        return View::make('filament.dashboard.subscription-notice')->viewData([
            'color' => $isEndingSoon ? 'warning' : 'info',
            'icon' => $isEndingSoon ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedClock,
            'heading' => __('dashboard.subscription_ends_at', ['date' => $endsAt->translatedFormat('j F Y')]),
            'description' => $isEndingSoon ? __('dashboard.subscription_expiring_soon') : null,
            'url' => Subscription::getUrl(),
        ]);
    }
}
