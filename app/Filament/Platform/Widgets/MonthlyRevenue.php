<?php

namespace App\Filament\Platform\Widgets;

use App\Models\SubscriptionPayment;
use App\Support\Currency;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

class MonthlyRevenue extends StatsOverviewWidget
{
    /**
     * Platform revenue is reported on Cairo month boundaries.
     */
    public const TIMEZONE = 'Africa/Cairo';

    protected static ?int $sort = 2;

    protected function getHeading(): ?string
    {
        return "This month's revenue";
    }

    /**
     * @return array<int, Stat>
     */
    protected function getStats(): array
    {
        return [
            Stat::make('Revenue this month', Currency::format($this->monthRevenue()))
                ->description($this->monthStart()->format('F Y').' ('.self::TIMEZONE.')')
                ->color('success'),
            Stat::make('Payments this month', $this->monthPaymentCount())
                ->description('Subscription payments recorded this month')
                ->color('info'),
        ];
    }

    public function monthRevenue(): float
    {
        return (float) $this->monthPayments()->sum('amount');
    }

    public function monthPaymentCount(): int
    {
        return $this->monthPayments()->count();
    }

    /**
     * Payments recorded inside the current Cairo month.
     *
     * @return Builder<SubscriptionPayment>
     */
    private function monthPayments(): Builder
    {
        $monthStart = $this->monthStart();

        return SubscriptionPayment::query()
            ->where('paid_at', '>=', $monthStart->utc())
            ->where('paid_at', '<', $monthStart->addMonth()->utc());
    }

    private function monthStart(): CarbonImmutable
    {
        return CarbonImmutable::now(self::TIMEZONE)->startOfMonth();
    }
}
