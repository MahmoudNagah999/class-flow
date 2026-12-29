<?php

namespace App\Filament\Widgets;

use App\Enums\StudentStatus;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Session;
use App\Models\Student;
use App\Support\Currency;
use App\Tenancy\SubscriptionAccess;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class DashboardStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    public static function canView(): bool
    {
        return ! app(SubscriptionAccess::class)->isBlocked();
    }

    protected function getHeading(): ?string
    {
        return __('dashboard.dashboard_overview');
    }

    protected function getStats(): array
    {
        $activeStudents = Student::query()
            ->where('status', StudentStatus::Active->value)
            ->count();

        $activeEnrollments = Enrollment::query()
            ->where('status', 'active')
            ->count();

        $timezone = app(TenantContext::class)->timezone();
        $today = CarbonImmutable::now($timezone)->startOfDay();
        $todaySessions = Session::query()
            ->where('starts_at', '>=', $today->utc())
            ->where('starts_at', '<', $today->addDay()->utc())
            ->where('status', '!=', 'cancelled')
            ->count();

        $validCharges = (float) Charge::query()
            ->where('status', 'valid')
            ->sum('amount');
        $validPayments = (float) Payment::query()
            ->where('status', 'valid')
            ->sum('amount');

        return [
            Stat::make(__('dashboard.active_students'), $activeStudents)
                ->description(__('dashboard.active_enrollments', ['count' => $activeEnrollments]))
                ->color('success'),
            Stat::make(__('dashboard.today_sessions'), $todaySessions)
                ->color('info'),
            Stat::make(__('dashboard.outstanding_balance'), Currency::format($validCharges - $validPayments)),
        ];
    }
}
