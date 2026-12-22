<?php

namespace App\Filament\Widgets;

use App\Enums\StudentStatus;
use App\Models\Charge;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\Session;
use App\Models\Student;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;

class DashboardStats extends StatsOverviewWidget
{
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

        $todaySessions = Session::query()
            ->whereDate('starts_at', Carbon::today())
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
            Stat::make(__('dashboard.outstanding_balance'), number_format($validCharges - $validPayments, 2)),
        ];
    }
}
