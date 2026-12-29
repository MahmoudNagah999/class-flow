<?php

use App\Filament\Platform\Widgets\MonthlyRevenue;
use App\Filament\Resources\TeachingGroups\Pages\ListTeachingGroups;
use App\Filament\Widgets\DashboardStats;
use App\Models\Charge;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Student;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\TeachingGroup;
use App\Models\User;
use App\Support\Currency;
use App\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('defines the Egyptian pound in config and formats it per locale', function (): void {
    expect(config('currency.code'))->toBe('EGP')
        ->and(Currency::symbol('en'))->toBe('EGP')
        ->and(Currency::symbol('ar'))->toBe('ج.م')
        ->and(Currency::format(1250, 'en'))->toBe('1,250.00 EGP')
        ->and(Currency::format(1250, 'ar'))->toBe('1,250.00 ج.م');
});

it('shows EGP in English and ج.م in Arabic on teaching group tables', function (): void {
    $user = User::factory()->create();
    $this->actingAs($user);
    app(TenantContext::class)->setCurrent($user->tenant);

    TeachingGroup::factory()->create([
        'name' => 'Currency Group',
        'default_price' => 150,
    ]);

    app()->setLocale('en');

    Livewire::test(ListTeachingGroups::class)
        ->assertSeeText('150.00 EGP')
        ->assertDontSeeText('USD');

    app()->setLocale('ar');

    Livewire::test(ListTeachingGroups::class)
        ->assertSeeText('150.00 ج.م')
        ->assertDontSeeText('USD');
});

it('shows the Egyptian pound on the dashboard and platform revenue widgets', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-12-24 10:00:00', 'UTC'));

    $user = User::factory()->create();
    app(TenantContext::class)->setCurrent($user->tenant);

    $student = Student::factory()->create();
    Charge::factory()->create(['student_id' => $student->getKey(), 'amount' => 500]);
    Payment::factory()->create(['student_id' => $student->getKey(), 'amount' => 200]);

    app()->setLocale('en');

    Livewire::test(DashboardStats::class)
        ->assertSeeText('300.00 EGP');

    app()->setLocale('ar');

    Livewire::test(DashboardStats::class)
        ->assertSeeText('300.00 ج.م');

    Filament::setCurrentPanel(Filament::getPanel('platform'));

    $subscription = Subscription::factory()->active()->create();
    $plan = Plan::factory()->create();

    SubscriptionPayment::factory()->create([
        'subscription_id' => $subscription->getKey(),
        'plan_id' => $plan->getKey(),
        'amount' => '75.00',
        'paid_at' => CarbonImmutable::parse('2026-12-10 10:00:00', 'UTC'),
    ]);

    app()->setLocale('en');

    Livewire::test(MonthlyRevenue::class)
        ->assertSeeText('75.00 EGP');

    app()->setLocale('ar');

    Livewire::test(MonthlyRevenue::class)
        ->assertSeeText('75.00 ج.م');
});
